<?php

namespace App\Engineering;

use Symfony\Component\Process\Process;

final class BastPdf
{
    public function render(array $snapshot): string
    {
        $binary = config('engineering.bast_pdf_binary', '/usr/local/bin/wkhtmltopdf');
        abort_unless(is_string($binary) && is_executable($binary) && function_exists('proc_open'), 503, 'Renderer PDF BAST belum tersedia.');
        $escape = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $rows = '';
        foreach ($snapshot['parties'] as $party => $person) {
            if ($person !== null) {
                $rows .= '<tr><th>'.$escape(['manager' => 'Manager', 'client' => 'Client', 'asset' => 'Diketahui Fixed Asset'][$party]).'</th><td>'.$escape($person['name']).'</td></tr>';
            }
        }
        $data = $snapshot['basis'];
        $draft = $snapshot['draft'];
        $minor = '';
        foreach ($snapshot['minor_items'] as $item) {
            $minor .= '<li>'.$escape($item['description']).' — PIC '.$escape($item['assignee_name']).' — tenggat '.$escape($item['due_on']).'</li>';
        }
        $asset = '';
        foreach ($data['assets'] as $item) {
            $asset .= '<li>'.$escape($item['code']).' · '.$escape($item['name']).' · '.$escape($item['location']).'</li>';
        }
        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111}h1{font-size:20px}table{width:100%;border-collapse:collapse}th,td{text-align:left;border:1px solid #aaa;padding:7px}pre{white-space:pre-wrap;word-wrap:break-word;font-family:DejaVu Sans,sans-serif}li{margin-bottom:7px}</style></head><body>'
            .'<h1>BERITA ACARA SERAH TERIMA</h1><p>Nomor '.$escape($snapshot['number']).' · '.$escape($draft['document_on']).' · proyek penuh</p>'
            .'<table><tr><th>Proyek</th><td>'.$escape($data['project_code']).' · '.$escape($data['project_name']).'</td></tr><tr><th>Permintaan</th><td>'.$escape($data['request_number']).'</td></tr>'.$rows.'</table>'
            .'<h2>Ruang lingkup</h2><pre>'.$escape($data['scope']).'</pre><h2>Uraian pekerjaan</h2><pre>'.$escape($draft['work_summary']).'</pre>'
            .'<h2>Kriteria dan hasil penerimaan</h2><pre>'.$escape($data['criteria'])."\n".$escape($data['uat']['summary']).'</pre>'
            .'<h2>Aset proyek</h2>'.($asset === '' ? '<p>Tidak terkait aset: '.$escape($snapshot['asset_na_reason']).'</p>' : '<ul>'.$asset.'</ul>')
            .'<h2>Penerimaan</h2><p>'.($snapshot['acceptance'] === 'conditional' ? 'Bersyarat: hanya temuan minor, tenggat paling lambat 14 hari sejak penerimaan BAST.' : 'Penuh tanpa temuan terbuka.').'</p><ul>'.$minor.'</ul>'
            .'<p>Dokumen ini memakai bukti persetujuan elektronik internal beserta jejak audit, atau PDF bertanda tangan yang diverifikasi. Bukan klaim tanda tangan tersertifikasi PSrE. Bukti elektronik disimpan bersama hash PDF yang sama.</p></body></html>';
        $process = new Process([$binary, '--quiet', '--encoding', 'UTF-8', '--disable-javascript', '--disable-local-file-access', '--disable-external-links', '--no-images', '-', '-']);
        $process->setInput($html);
        $process->setTimeout(25);
        try {
            $process->run();
        } catch (\Throwable) {
            abort(503, 'Pembuatan PDF BAST gagal.');
        }
        $pdf = $process->getOutput();
        abort_unless($process->isSuccessful() && str_starts_with($pdf, '%PDF-') && strlen($pdf) <= 20 * 1024 * 1024, 503, 'Renderer belum menghasilkan PDF BAST yang valid.');

        return $pdf;
    }
}
