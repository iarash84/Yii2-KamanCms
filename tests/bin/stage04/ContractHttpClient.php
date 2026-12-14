<?php

declare(strict_types=1);

final class ContractHttpClient
{
    private $handle;
    private string $baseUrl;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->handle = curl_init();
        if ($this->handle === false) {
            throw new RuntimeException('cURL initialization failed.');
        }
        curl_setopt_array($this->handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_PROXY => '',
            CURLOPT_USERAGENT => 'KamanCMS-Stage04-Contract/1.0',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
        ]);
    }

    public function request(string $method, string $path, ?array $fields = null, ?string $uploadPath = null): HttpResponse
    {
        $headers = [];
        $requestHeaders = ['Accept: text/html,application/xhtml+xml'];
        $options = [
            CURLOPT_URL => $this->baseUrl . $path,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_POSTFIELDS => null,
            CURLOPT_HTTPHEADER => $requestHeaders,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers): int {
                $length = strlen($line);
                if (preg_match('/^HTTP\/\S+\s+\d+/', $line)) {
                    $headers = [];
                } elseif (strpos($line, ':') !== false) {
                    [$name, $value] = explode(':', $line, 2);
                    $headers[strtolower(trim($name))][] = trim($value);
                }
                return $length;
            },
        ];

        if ($fields !== null) {
            if ($uploadPath !== null) {
                $fields['OpportunityForm[resume]'] = new CURLFile($uploadPath, 'application/pdf', 'stage04-synthetic.pdf');
                $options[CURLOPT_POSTFIELDS] = $fields;
            } else {
                $options[CURLOPT_POSTFIELDS] = http_build_query($fields);
                $requestHeaders[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        }
        $options[CURLOPT_HTTPHEADER] = $requestHeaders;

        curl_setopt_array($this->handle, $options);
        $body = curl_exec($this->handle);
        if ($body === false) {
            throw new RuntimeException('HTTP request failed; inspect only the local test server.');
        }
        $status = (int) curl_getinfo($this->handle, CURLINFO_RESPONSE_CODE);
        return new HttpResponse($status, $headers, (string) $body);
    }

    public function __destruct()
    {
        if ($this->handle !== false) {
            curl_close($this->handle);
        }
    }
}
