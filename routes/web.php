<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Storage;

// Main page with form
Route::get('/', function () {
    $files = [];
    $downloadDir = storage_path('app/downloads');
    
    if (file_exists($downloadDir)) {
        $fileList = glob($downloadDir . '/*');
        foreach ($fileList as $file) {
            if (is_file($file)) {
                $files[] = [
                    'name' => basename($file),
                    'size' => filesize($file),
                    'modified' => filemtime($file)
                ];
            }
        }
    }
    
    return view('downloader', ['files' => $files]);
})->name('download.form');

// Handle form submission
Route::post('/download', function (Request $request) {
    // Check if yt-dlp is installed
    $ytDlpCheck = shell_exec('which yt-dlp');
    if (empty(trim($ytDlpCheck))) {
        return redirect()->back()->with('error', 'yt-dlp is not installed. Please install it on the server.');
    }

    $request->validate([
        'url' => 'required|url',
        'format' => 'required|in:mp4,mp3',
        'resolution' => 'sometimes|in:best,1080,720,480,360,worst',
        'quality' => 'sometimes|in:best,320,256,192,128,worst'
    ]);

    $url = $request->input('url');
    $format = $request->input('format');
    $resolution = $request->input('resolution', 'best');
    $quality = $request->input('quality', 'best');

    $outputDir = storage_path('app/downloads');
    if (!file_exists($outputDir)) {
        mkdir($outputDir, 0777, true);
    }

    try {
        // Build the yt-dlp command based on format and quality
        $command = ['yt-dlp'];
        
        if ($format === 'mp4') {
            // Video download with selected resolution
            switch ($resolution) {
                case 'best':
                    $command = array_merge($command, ['-f', 'bestvideo[ext=mp4]+bestaudio[ext=m4a]/best[ext=mp4]/best']);
                    break;
                case '1080':
                    $command = array_merge($command, ['-f', 'bestvideo[height<=1080][ext=mp4]+bestaudio[ext=m4a]/best[height<=1080][ext=mp4]/best']);
                    break;
                case '720':
                    $command = array_merge($command, ['-f', 'bestvideo[height<=720][ext=mp4]+bestaudio[ext=m4a]/best[height<=720][ext=mp4]/best']);
                    break;
                case '480':
                    $command = array_merge($command, ['-f', 'bestvideo[height<=480][ext=mp4]+bestaudio[ext=m4a]/best[height<=480][ext=mp4]/best']);
                    break;
                case '360':
                    $command = array_merge($command, ['-f', 'bestvideo[height<=360][ext=mp4]+bestaudio[ext=m4a]/best[height<=360][ext=mp4]/best']);
                    break;
                case 'worst':
                    $command = array_merge($command, ['-f', 'worstvideo[ext=mp4]+worstaudio[ext=m4a]/worst[ext=mp4]/worst']);
                    break;
            }
            $command[] = '--merge-output-format';
            $command[] = 'mp4';
            
        } else { // mp3
            // Audio download with selected quality
            switch ($quality) {
                case 'best':
                    $command = array_merge($command, ['-f', 'bestaudio']);
                    break;
                case '320':
                    $command = array_merge($command, ['-f', 'bestaudio[abr<=320]']);
                    break;
                case '256':
                    $command = array_merge($command, ['-f', 'bestaudio[abr<=256]']);
                    break;
                case '192':
                    $command = array_merge($command, ['-f', 'bestaudio[abr<=192]']);
                    break;
                case '128':
                    $command = array_merge($command, ['-f', 'bestaudio[abr<=128]']);
                    break;
                case 'worst':
                    $command = array_merge($command, ['-f', 'worstaudio']);
                    break;
            }
            $command[] = '--audio-format';
            $command[] = 'mp3';
            $command[] = '--audio-quality';
            $command[] = '0'; // Best quality for conversion
        }

        // Add output format and URL
        $command = array_merge($command, [
            '-o', $outputDir . '/%(title)s.%(ext)s',
            '--no-playlist',
            '--no-check-certificates',
            '--ignore-errors',
            $url
        ]);

        $process = new Process($command);
        $process->setTimeout(600); // 10 minutes timeout for longer downloads
        $process->run();

        if (!$process->isSuccessful()) {
            $error = trim($process->getErrorOutput());
            \Log::error('Download failed: ' . $error);
            
            // Provide more user-friendly error messages
            if (strpos($error, 'Unsupported URL') !== false) {
                $error = 'Unsupported URL or platform. Please check the link.';
            } elseif (strpos($error, 'Private video') !== false) {
                $error = 'This video is private or requires login.';
            } elseif (strpos($error, 'not found') !== false) {
                $error = 'Video not found or removed.';
            }
            
            return redirect()->back()->with('error', 'Download failed: ' . $error);
        }

        $output = $process->getOutput();
        \Log::info('Download completed: ' . $output);

        return redirect()->back()->with('success', 'Download completed successfully! Check your downloads folder.');

    } catch (\Exception $e) {
        \Log::error('Exception: ' . $e->getMessage());
        return redirect()->back()->with('error', 'Server error: ' . $e->getMessage());
    }
})->name('download.post');

// Route to view downloaded files
Route::get('/downloads', function () {
    $files = [];
    $downloadDir = storage_path('app/downloads');
    
    if (file_exists($downloadDir)) {
        $fileList = glob($downloadDir . '/*');
        foreach ($fileList as $file) {
            if (is_file($file)) {
                $files[] = [
                    'name' => basename($file),
                    'size' => filesize($file),
                    'modified' => filemtime($file)
                ];
            }
        }
    }
    
    return response()->json(['files' => $files]);
})->name('downloads.list');