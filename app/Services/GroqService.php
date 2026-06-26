<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class GroqService
{
    protected string $apiKey;
    protected string $baseUrl;
    protected string $model;
    protected int $timeout;

    public function __construct()
    {
        $this->apiKey   = config('services.groq.api_key');
        $this->baseUrl  = config('services.groq.base_url', 'https://api.groq.com/openai/v1');
        $this->model    = config('services.groq.model', 'llama-3.3-70b-versatile');
        $this->timeout  = (int) config('services.groq.timeout', 60);
    }

    public function sendMessage(array $messages, ?string $systemPrompt = null): string
    {
        $payload = [
            'model'    => $this->model,
            'messages' => $this->buildMessages($messages, $systemPrompt),
            'temperature' => 0.7,
            'max_tokens'  => 2048,
        ];

        $response = Http::withToken($this->apiKey)
            ->timeout($this->timeout)
            ->withoutVerifying()
            ->post("{$this->baseUrl}/chat/completions", $payload);

        if ($response->failed()) {
            throw new \Exception('Groq API request failed: ' . $response->status() . ' - ' . $response->body());
        }

        return $response->json('choices.0.message.content', 'No response from Groq');
    }

    public function chat(array $messages, ?string $systemPrompt = null): string
    {
        // Check if any message has attachments; delegate accordingly
        $hasAttachments = collect($messages)->contains(fn ($m) => !empty($m['attachments']));

        return $hasAttachments
            ? $this->processMessagesWithAttachments($messages, $systemPrompt)
            : $this->sendMessage($messages, $systemPrompt);
    }

    public function processMessagesWithAttachments(array $messages, ?string $systemPrompt = null): string
    {
        $processedMessages = array_map(function ($message) {
            if ($message['role'] === 'user' && !empty($message['attachments'])) {
                $content = $message['content'] ?? '';
                foreach ($message['attachments'] as $attachment) {
                    // Normalize: accept both ChatAttachment model and plain array
                    if ($attachment instanceof \App\Models\ChatAttachment) {
                        $attachmentArray = [
                            'filename' => $attachment->original_filename,
                            'path'     => $attachment->storage_path,
                        ];
                    } else {
                        $attachmentArray = (array) $attachment;
                    }
                    $content .= "\n\n[Attachment: {$attachmentArray['filename']}]\n";
                    $content .= $this->extractFileContent($attachmentArray);
                }
                $message['content'] = $content;
                unset($message['attachments']);
            }
            return $message;
        }, $messages);

        return $this->sendMessage($processedMessages, $systemPrompt);
    }

    protected function extractFileContent(array $attachment): string
    {
        $storagePath = $attachment['path'] ?? null;
        if (!$storagePath) {
            return '[File not found]';
        }

        $fullPath  = storage_path('app/private/' . $storagePath);
        $extension = strtolower(pathinfo($attachment['filename'], PATHINFO_EXTENSION));

        if (!file_exists($fullPath)) {
            return '[File not found]';
        }

        return match ($extension) {
            'pdf'         => $this->extractPdfContent($fullPath),
            'json'        => substr(file_get_contents($fullPath), 0, 8000),
            'txt'         => file_get_contents($fullPath),
            'csv'         => $this->extractCsvContent($fullPath),
            'xlsx', 'xls' => $this->extractSpreadsheetContent($fullPath),
            'docx'        => $this->extractDocxContent($fullPath),
            default        => '[Unsupported file type: ' . $extension . ']',
        };
    }

    protected function extractPdfContent(string $fullPath): string
    {
        try {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf    = $parser->parseFile($fullPath);
            $text   = '';
            foreach ($pdf->getPages() as $page) {
                $text .= $page->getText();
            }
            return substr($text, 0, 15000);
        } catch (\Exception $e) {
            return '[PDF parsing failed]';
        }
    }

    protected function extractCsvContent(string $fullPath): string
    {
        $lines = file($fullPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $rows  = array_slice($lines, 0, 100);
        return implode("\n", array_map(fn ($row) => str_replace(',', ' | ', $row), $rows));
    }

    protected function extractSpreadsheetContent(string $fullPath): string
    {
        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
            $sheet       = $spreadsheet->getActiveSheet();
            $text        = '';
            foreach (array_slice($sheet->toArray(), 0, 200) as $row) {
                $text .= implode(' | ', array_map(fn ($c) => (string) ($c ?? ''), $row)) . "\n";
            }
            return substr($text, 0, 15000);
        } catch (\Exception $e) {
            return '[Spreadsheet parsing failed]';
        }
    }

    protected function extractDocxContent(string $fullPath): string
    {
        try {
            $zip = new \ZipArchive();
            if ($zip->open($fullPath) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                $dom = new \DOMDocument();
                @$dom->loadXML($xml);
                $text = '';
                foreach ($dom->getElementsByTagName('t') as $node) {
                    $text .= $node->nodeValue;
                }
                return substr($text, 0, 15000);
            }
            return '[DOCX opening failed]';
        } catch (\Exception $e) {
            return '[DOCX parsing failed]';
        }
    }

    protected function buildMessages(array $messages, ?string $systemPrompt = null): array
    {
        $groqMessages = [];

        if ($systemPrompt) {
            $groqMessages[] = ['role' => 'system', 'content' => $systemPrompt];
        }

        foreach ($messages as $message) {
            $groqMessages[] = [
                'role'    => $message['role'] === 'user' ? 'user' : 'assistant',
                'content' => $message['content'] ?? '',
            ];
        }

        return $groqMessages;
    }

    public function testConnection(): array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout($this->timeout)
                ->withoutVerifying()
                ->get("{$this->baseUrl}/models");

            if ($response->successful()) {
                return ['success' => true, 'message' => 'Groq API connection successful'];
            }

            return ['success' => false, 'message' => 'API returned status ' . $response->status()];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}