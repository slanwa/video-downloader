<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Process\Process;

Route::post('/download', function (Request $request) {
    $url = $request->input('url');
    $format = $request->input('format', 'mp4');

    if (!$url) {
        return response()->json(['error' => 'URL is required'], 400);
    }

    $outputDir = storage_path('app/downloads');
    if (!file_exists($outputDir)) {
        mkdir($outputDir, 0777, true);
    }

    $outputFile = $outputDir . '/%(title)s.%(ext)s';

    // Run yt-dlp process
    $process = new Process([
        'yt-dlp',
        '-f', $format === 'mp3' ? 'bestaudio' : 'bestvideo+bestaudio',
        '-o', $outputFile,
        $url
    ]);

    $process->run();

    if (!$process->isSuccessful()) {
        // Return ONLY JSON
        return response()->json([
            'error' => trim($process->getErrorOutput())
        ], 500);
    }

    return response()->json([
        'message' => 'Download complete',
        'file' => $outputFile
    ]);
});
