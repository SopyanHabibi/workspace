<?php

namespace App\Services\Ai;

/**
 * Mengambil isi field "reply" dari JSON yang masih mengalir potong demi potong,
 * sehingga teks balasan bisa ditampilkan sebelum seluruh JSON selesai.
 */
class ReplyStreamer
{
    private string $head = '';

    private bool $inReply = false;

    private bool $done = false;

    private bool $escape = false;

    private ?string $unicode = null;

    private ?int $highSurrogate = null;

    public function feed(string $chunk): string
    {
        if ($this->done) {
            return '';
        }

        if (! $this->inReply) {
            $this->head .= $chunk;

            if (! preg_match('/"reply"\s*:\s*"/', $this->head, $m, PREG_OFFSET_CAPTURE)) {
                $this->head = substr($this->head, -40); // cukup untuk menyambung penanda yang terpotong

                return '';
            }

            $chunk = substr($this->head, $m[0][1] + strlen($m[0][0]));
            $this->head = '';
            $this->inReply = true;
        }

        $out = '';

        foreach (preg_split('//u', $chunk, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            if ($this->unicode !== null) {
                $this->unicode .= $ch;

                if (strlen($this->unicode) === 4) {
                    $out .= $this->codepoint((int) hexdec($this->unicode));
                    $this->unicode = null;
                }

                continue;
            }

            if ($this->escape) {
                $this->escape = false;

                if ($ch === 'u') {
                    $this->unicode = '';
                } elseif ($ch === 'n') {
                    $out .= "\n";
                } elseif ($ch === 't') {
                    $out .= "\t";
                } elseif ($ch === 'r' || $ch === 'b' || $ch === 'f') {
                    // diabaikan
                } else {
                    $out .= $ch; // \" \\ \/
                }

                continue;
            }

            if ($ch === '\\') {
                $this->escape = true;
            } elseif ($ch === '"') {
                $this->done = true;
                break;
            } else {
                $out .= $ch;
            }
        }

        return $out;
    }

    private function codepoint(int $code): string
    {
        if ($code >= 0xD800 && $code <= 0xDBFF) {
            $this->highSurrogate = $code;

            return '';
        }

        if ($code >= 0xDC00 && $code <= 0xDFFF && $this->highSurrogate !== null) {
            $code = 0x10000 + (($this->highSurrogate - 0xD800) << 10) + ($code - 0xDC00);
            $this->highSurrogate = null;
        }

        return mb_chr($code, 'UTF-8') ?: '';
    }
}