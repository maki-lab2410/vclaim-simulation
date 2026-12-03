<?php
/**
 * Minimal pure-PHP LZString URI-component compressor for BPJS VClaim 2.0 wire compatibility.
 * Produces output decodable by standard LZString::decompressFromEncodedURIComponent().
 * Zero external dependencies (no Composer required).
 */
declare(strict_types=1);

class VClaimLZString {
    private const KEY_URI = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+-$';

    public static function compressToEncodedURIComponent(?string $input): string {
        if ($input === null) return '';
        if ($input === '') return '';
        $alphabet = self::KEY_URI;
        return self::compress($input, 6, static fn(int $a): string => $alphabet[$a]);
    }

    private static function compress(string $uncompressed, int $bitsPerChar, callable $getCharFromInt): string {
        $chars = preg_split('//u', $uncompressed, -1, PREG_SPLIT_NO_EMPTY);
        $len = count($chars);
        $dict = [];
        $dictToCreate = [];
        $c = '';
        $wc = '';
        $w = '';
        $enlargeIn = 2;
        $dictSize = 3;
        $numBits = 2;
        $data = [];
        $dataVal = 0;
        $dataPos = 0;

        $writeBits = static function (int $value, int $count) use (&$data, &$dataVal, &$dataPos, $bitsPerChar, $getCharFromInt): void {
            for ($i = 0; $i < $count; $i++) {
                $dataVal = ($dataVal << 1) | ($value & 1);
                if ($dataPos === $bitsPerChar - 1) {
                    $dataPos = 0;
                    $data[] = $getCharFromInt($dataVal);
                    $dataVal = 0;
                } else {
                    $dataPos++;
                }
                $value >>= 1;
            }
        };

        $emitWord = static function (string $word) use (&$dict, &$dictToCreate, &$numBits, &$enlargeIn, $writeBits): void {
            if (isset($dictToCreate[$word])) {
                $code = self::ordUtf8($word);
                if ($code < 256) {
                    $writeBits(0, $numBits);
                    $writeBits($code, 8);
                } else {
                    $writeBits(1, $numBits);
                    $writeBits($code, 16);
                }
                $enlargeIn--;
                if ($enlargeIn === 0) {
                    $enlargeIn = 1 << $numBits;
                    $numBits++;
                }
                unset($dictToCreate[$word]);
            } else {
                $writeBits($dict[$word], $numBits);
            }
            $enlargeIn--;
            if ($enlargeIn === 0) {
                $enlargeIn = 1 << $numBits;
                $numBits++;
            }
        };

        for ($ii = 0; $ii < $len; $ii++) {
            $c = $chars[$ii];
            if (!isset($dict[$c])) {
                $dict[$c] = $dictSize++;
                $dictToCreate[$c] = true;
            }
            $wc = $w . $c;
            if (isset($dict[$wc])) {
                $w = $wc;
            } else {
                $emitWord($w);
                $dict[$wc] = $dictSize++;
                $w = $c;
            }
        }

        if ($w !== '') {
            $emitWord($w);
        }

        // End-of-stream marker (2)
        $writeBits(2, $numBits);

        // Flush remaining bits
        while (true) {
            $dataVal <<= 1;
            if ($dataPos === $bitsPerChar - 1) {
                $data[] = $getCharFromInt($dataVal);
                break;
            }
            $dataPos++;
        }

        return implode('', $data);
    }

    private static function ordUtf8(string $ch): int {
        $u16 = mb_convert_encoding($ch, 'UTF-16BE', 'UTF-8');
        $arr = unpack('n', $u16);
        return $arr ? (int)$arr[1] : 0;
    }
}
