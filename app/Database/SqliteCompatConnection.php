<?php

namespace App\Database;

use Illuminate\Database\SQLiteConnection;

/**
 * Koneksi SQLite untuk mode lokal/staging-test.
 *
 * Kode aplikasi aslinya ditulis untuk SQL Server (TOP, convert(nvarchar..),
 * nama tabel 3 bagian "DB.dbo.Tabel"). Kelas ini menerjemahkan sintaks
 * tersebut ke SQLite supaya controller/model tidak perlu diubah.
 */
class SqliteCompatConnection extends SQLiteConnection
{
    public function select($query, $bindings = [], $useReadPdo = true)
    {
        return parent::select($this->translate($query), $bindings, $useReadPdo);
    }

    public function statement($query, $bindings = [])
    {
        return parent::statement($this->translate($query), $bindings);
    }

    public function affectingStatement($query, $bindings = [])
    {
        return parent::affectingStatement($this->translate($query), $bindings);
    }

    public function unprepared($query)
    {
        return parent::unprepared($this->translate($query));
    }

    /**
     * Terjemahkan dialek SQL Server -> SQLite.
     */
    protected function translate($sql)
    {
        if (! is_string($sql) || $sql === '') {
            return $sql;
        }

        // Beberapa query di GameController memakai non-breaking space (U+00A0)
        // di klausa ORDER BY; SQLite tidak menganggapnya pemisah token.
        $sql = preg_replace('/\x{00A0}/u', ' ', $sql);

        // "RanGameS1"."dbo"."ChaInfo"  ->  "RanGameS1"."ChaInfo"
        $sql = preg_replace('/"dbo"\s*\.\s*/i', '', $sql);
        $sql = preg_replace('/\.\s*"dbo"/i', '', $sql);

        // RanGameS1.dbo.ChaInfo  ->  "RanGameS1".ChaInfo
        $sql = preg_replace('/\b([A-Za-z_][A-Za-z0-9_]*)\.dbo\./i', '"$1".', $sql);

        // sisa .dbo.
        $sql = preg_replace('/\.dbo\./i', '.', $sql);

        // Referensi kolom tiga bagian ("RanLogS1"."LogGmCommand"."ChaNum" atau
        // "RanLogS1".LogGmCommand.ChaNum) tidak dikenali SQLite saat tabelnya
        // dibaca dari database utama -> jadikan dua bagian.
        $sql = preg_replace(
            '/"([A-Za-z_][A-Za-z0-9_]*)"\s*\.\s*"?([A-Za-z_][A-Za-z0-9_]*)"?\s*\.\s*"?([A-Za-z_][A-Za-z0-9_]*)"?/',
            '"$2"."$3"',
            $sql
        );

        // TOP n  ->  LIMIT n
        if (preg_match('/\bselect\s+top\s+(\d+)\s+/i', $sql, $m)) {
            $limit = $m[1];
            $sql = preg_replace('/\bselect\s+top\s+\d+\s+/i', 'select ', $sql, 1);
            $sql = rtrim($sql);
            if (substr($sql, -1) === ';') {
                $sql = substr($sql, 0, -1).' limit '.$limit.';';
            } else {
                $sql .= ' limit '.$limit;
            }
        }

        // convert(nvarchar(50), x) -> CAST(x AS TEXT)
        $sql = preg_replace(
            '/\bconvert\s*\(\s*nvarchar\s*\(\s*\d+\s*\)\s*,\s*([^()]+?)\s*\)/i',
            'CAST($1 AS TEXT)',
            $sql
        );

        // Fungsi umum SQL Server -> padanan SQLite
        $sql = preg_replace('/\bgetdate\s*\(\s*\)/i', 'CURRENT_TIMESTAMP', $sql);
        $sql = preg_replace('/\bisnull\s*\(/i', 'ifnull(', $sql);
        $sql = preg_replace('/\blen\s*\(/i', 'length(', $sql);

        return $sql;
    }
}
