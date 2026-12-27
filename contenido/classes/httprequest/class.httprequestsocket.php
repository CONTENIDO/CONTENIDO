<?php

/**
 * This file contains an implementation of HttpRequest using fsockopen
 *
 * @package    Core
 * @subpackage Core
 * @author     Mischa Holz
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * fsockopen implementation of HttpRequest.
 *
 * @package    Core
 * @subpackage Core
 * @extends cHttpRequest<cHttpRequestSocket>
 */
class cHttpRequestSocket extends cHttpRequest
{

    /** Array for the post parameters. */
    protected array $postParams = [];

    /** Array for the get parameters. */
    protected array $getParams = [];

    /** Array for the HTTP-headers. */
    protected array $headers = [];

    /** Request URL. */
    protected string $url;

    /** Boundary for the multipart from-data. */
    protected string $boundary = '';

    /** The HTTP header. */
    protected string $header = '';

    /** The HTTP body. */
    protected string $body = '';

    /**
     * @inheritDoc
     */
    public function __construct(string $url = '')
    {
        $this->url = $url;
    }

    /**
     * @inheritDoc
     */
    public function setURL(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setGetParams(array $getParams): static
    {
        $this->getParams = $getParams;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setPostParams(array $postParams): static
    {
        $this->postParams = $postParams;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setHeaders(array $headers): static
    {
        $this->headers = $headers;

        return $this;
    }

    /**
     * Inserts the custom headers into the header string.
     */
    protected function prepareHeaders(): void
    {
        if (empty($this->headers)) {
            return;
        }

        $this->header = '';
        foreach ($this->headers as $key => $value) {
            $headerString = '';
            if (is_array($value)) {
                $headerString .= $value[0] . ': ' . $value[1];
            } else {
                $headerString .= $key . ': ' . $value;
            }
            $this->header .= $headerString . "\r\n";
        }
    }

    /**
     * Appends teh GET array to the URL.
     */
    protected function prepareGetRequest(): void
    {
        if (!empty($this->getParams)) {
            if (!cString::contains($this->url, '?')) {
                $this->url .= '?';
            } else {
                $this->url .= '&';
            }
            foreach ($this->getParams as $key => $value) {
                $this->url .= urlencode($key) . '=' . urlencode($value) . '&';
            }
            $this->url = cString::getPartOfString($this->url, 0, cString::getStringLength($this->url) - 1);
        }
    }

    /**
     * Prepares the headers to send a POST request and encodes the data.
     */
    protected function preparePostRequest(): void
    {
        $this->boundary = cRandomizer::getBytes(64);
        $this->headers['Content-Type'] = 'multipart/form-data; boundary=' . $this->boundary;
        $this->boundary = '--' . $this->boundary;

        $this->body = $this->boundary . "\r\n";
        foreach ($this->postParams as $key => $value) {
            $this->body .= 'Content-Disposition: form-data; name="' . $key . "\"\r\n\r\n";
            $this->body .= $value . "\r\n";
            $this->body .= $this->boundary . "\r\n";
        }
        $this->headers['Content-Length'] = cString::getStringLength($this->body);
    }

    /**
     * Send the request to the server.
     *
     * @param bool $return Weather the function should return the servers response
     * @param string $method GET or PUT
     * @param bool $returnHeaders Weather the headers should be included in the response
     */
    protected function sendRequest(bool $return, string $method, bool $returnHeaders = false): bool|string
    {
        if (!(cString::findFirstPos($this->url, 'http') === 0)) {
            $this->url = 'http://' . $this->url;
        }

        $urlInfo = @parse_url($this->url);
        $scheme = '';
        if (empty($urlInfo['port'])) {
            if ($urlInfo['scheme'] == 'https') {
                $urlInfo['port'] = 443;
                $scheme = 'ssl://';
            } else {
                $urlInfo['port'] = 80;
            }
        }

        $this->headers['Host'] = !empty($this->headers['Host']) ? $this->headers['Host'] : $urlInfo['host'];
        $this->headers['Connection'] = !empty($this->headers['Connection']) ? $this->headers['Host'] : 'close';
        $this->headers['Accept'] = !empty($this->headers['Accept']) ? $this->headers['Host'] : '*/*';

        $this->prepareHeaders();

        $handle = @fsockopen($scheme . $urlInfo['host'], $urlInfo['port']);
        if (!$handle) {
            return false;
        }

        $request = $method . ' ';
        $request .= $urlInfo['path'] . '?' . $urlInfo['query'] . ' HTTP/1.1' . "\r\n";
        $request .= $this->header . "\r\n";
        $request .= $this->body;

        fwrite($handle, $request);

        $ret = '';
        while (!feof($handle)) {
            $ret .= fgets($handle);
        }

        fclose($handle);

        if ($return) {
            if (!$returnHeaders) {
                $ret = cString::getPartOfString(cString::strstr($ret, "\r\n\r\n"), cString::getStringLength("\r\n\r\n"));
            }
            return $ret;
        } else {
            return cString::findFirstPos(cString::strstr($ret, '\r\n', true), '200') !== false;
        }
    }

    /**
     * @inheritDoc
     */
    public function postRequest(bool $return = true, bool $returnHeaders = false): bool|string
    {
        $this->preparePostRequest();

        return $this->sendRequest($return, 'POST', $returnHeaders);
    }

    /**
     * @inheritDoc
     */
    public function getRequest(bool $return = true, bool $returnHeaders = false): bool|string
    {
        $this->prepareGetRequest();

        return $this->sendRequest($return, 'GET', $returnHeaders);
    }

    /**
     * @inheritDoc
     */
    public function request(bool $return = true, bool $returnHeaders = false): bool|string
    {
        $this->prepareGetRequest();
        $this->preparePostRequest();

        return $this->sendRequest($return, 'POST', $returnHeaders);
    }
}
