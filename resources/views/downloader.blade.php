<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Downloader</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .card {
            transition: all 0.3s ease;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .loading {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        #resolutionGroup {
            display: none;
        }
        #qualityGroup {
            display: none;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-purple-50 min-h-screen flex items-center justify-center p-4">
    <div class="card bg-white rounded-xl shadow-lg p-6 w-full max-w-md">
        <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">🎬 Smart Downloader</h1>

        @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            ⚠️ {{ session('error') }}
        </div>
        @endif

        @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            ✅ {{ session('success') }}
        </div>
        @endif

        <form id="downloadForm" action="{{ route('download.post') }}" method="POST">
            @csrf
            
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="url">
                    Video / Audio Link
                </label>
                <input
                    type="text"
                    id="url"
                    name="url"
                    placeholder="Paste YouTube, Twitter, Instagram link..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    value="{{ old('url') }}"
                    required
                >
                @error('url')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="format">
                    Choose Format
                </label>
                <select
                    id="format"
                    name="format"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    onchange="toggleQualityOptions()"
                >
                    <option value="mp4" {{ old('format', 'mp4') == 'mp4' ? 'selected' : '' }}>🎥 MP4 (Video)</option>
                    <option value="mp3" {{ old('format') == 'mp3' ? 'selected' : '' }}>🎵 MP3 (Audio)</option>
                </select>
            </div>

            <!-- Video Resolution Options -->
            <div id="resolutionGroup" class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="resolution">
                    Video Resolution
                </label>
                <select
                    id="resolution"
                    name="resolution"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                >
                    <option value="best" {{ old('resolution', 'best') == 'best' ? 'selected' : '' }}>🏆 Best Available</option>
                    <option value="1080" {{ old('resolution') == '1080' ? 'selected' : '' }}>📺 1080p (Full HD)</option>
                    <option value="720" {{ old('resolution') == '720' ? 'selected' : '' }}>📺 720p (HD)</option>
                    <option value="480" {{ old('resolution') == '480' ? 'selected' : '' }}>📺 480p (SD)</option>
                    <option value="360" {{ old('resolution') == '360' ? 'selected' : '' }}>📺 360p (Low)</option>
                    <option value="worst" {{ old('resolution') == 'worst' ? 'selected' : '' }}>📺 Worst Quality</option>
                </select>
            </div>

            <!-- Audio Quality Options -->
            <div id="qualityGroup" class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="quality">
                    Audio Quality
                </label>
                <select
                    id="quality"
                    name="quality"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                >
                    <option value="best" {{ old('quality', 'best') == 'best' ? 'selected' : '' }}>🎧 Best Quality</option>
                    <option value="320" {{ old('quality') == '320' ? 'selected' : '' }}>🎧 320 kbps (High)</option>
                    <option value="256" {{ old('quality') == '256' ? 'selected' : '' }}>🎧 256 kbps (Good)</option>
                    <option value="192" {{ old('quality') == '192' ? 'selected' : '' }}>🎧 192 kbps (Medium)</option>
                    <option value="128" {{ old('quality') == '128' ? 'selected' : '' }}>🎧 128 kbps (Basic)</option>
                    <option value="worst" {{ old('quality') == 'worst' ? 'selected' : '' }}>🎧 Worst Quality</option>
                </select>
            </div>

            <div class="flex space-x-3">
                <button
                    type="submit"
                    id="downloadBtn"
                    class="flex-1 bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white font-bold py-3 px-4 rounded-md focus:outline-none focus:shadow-outline transition duration-300"
                >
                    <span id="btnText">⬇️ Start Download</span>
                    <span id="loadingSpinner" class="hidden">⏳ Downloading...</span>
                </button>
                
                <button
                    type="button"
                    onclick="clearForm()"
                    class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-4 rounded-md focus:outline-none focus:shadow-outline transition duration-300"
                >
                    🗑️ Clear
                </button>
            </div>
        </form>

        <p class="text-sm text-gray-600 mt-6 text-center">
            💡 Paste a valid link from YouTube, Twitter, Instagram, etc. and enjoy your media!
        </p>

        @if($files && count($files) > 0)
        <div class="mt-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-3">📁 Downloaded Files:</h2>
            <div class="space-y-2 max-h-40 overflow-y-auto">
                @foreach($files as $file)
                <div class="bg-gray-50 p-3 rounded-md flex justify-between items-center">
                    <span class="text-sm text-gray-700 truncate">{{ $file['name'] }}</span>
                    <span class="text-xs text-gray-500">{{ number_format($file['size'] / 1024 / 1024, 2) }} MB</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

<script>
    function clearForm() {
        document.getElementById('url').value = '';
        document.getElementById('format').value = 'mp4';
        // Hide alert messages
        const alerts = document.querySelectorAll('.bg-red-100, .bg-green-100');
        alerts.forEach(alert => {
            alert.style.display = 'none';
        });
    }

    function toggleQualityOptions() {
        const format = document.getElementById('format').value;
        const resolutionGroup = document.getElementById('resolutionGroup');
        const qualityGroup = document.getElementById('qualityGroup');
        
        if (format === 'mp4') {
            resolutionGroup.style.display = 'block';
            qualityGroup.style.display = 'none';
        } else if (format === 'mp3') {
            resolutionGroup.style.display = 'none';
            qualityGroup.style.display = 'block';
        }
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        toggleQualityOptions();
    });

    document.getElementById('downloadForm').addEventListener('submit', function(e) {
        const btn = document.getElementById('downloadBtn');
        const btnText = document.getElementById('btnText');
        const spinner = document.getElementById('loadingSpinner');
        
        btn.disabled = true;
        btn.classList.add('opacity-50', 'cursor-not-allowed');
        btnText.classList.add('hidden');
        spinner.classList.remove('hidden');
    });

    // Auto-clear success messages after 5 seconds
    @if(session('success'))
    setTimeout(function() {
        const successAlert = document.querySelector('.bg-green-100');
        if (successAlert) {
            successAlert.style.display = 'none';
        }
    }, 5000);
    @endif

    // Auto-clear error messages after 5 seconds
    @if(session('error'))
    setTimeout(function() {
        const errorAlert = document.querySelector('.bg-red-100');
        if (errorAlert) {
            errorAlert.style.display = 'none';
        }
    }, 5000);
    @endif
</script>
</body>
</html>