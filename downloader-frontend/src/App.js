import { useState, useEffect } from "react";
import "./App.css";

function App() {
  const [url, setUrl] = useState("");
  const [format, setFormat] = useState("mp4");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [csrfToken, setCsrfToken] = useState("");

  // Fetch CSRF token on component mount
  useEffect(() => {
    const fetchCsrfToken = async () => {
      try {
        const res = await fetch("http://localhost:8000/csrf-token", {
          method: 'GET',
          credentials: 'include', // This is crucial for cookies
          headers: {
            'Accept': 'application/json',
          },
        });
        
        if (!res.ok) {
          throw new Error(`HTTP error! status: ${res.status}`);
        }
        
        const data = await res.json();
        setCsrfToken(data.csrf_token);
      } catch (err) {
        console.error('Failed to fetch CSRF token:', err);
        // Try test endpoint to check if CORS is working at all
        testCors();
      }
    };

    const testCors = async () => {
      try {
        const res = await fetch("http://localhost:8000/test-cors", {
          credentials: 'include',
        });
        console.log('CORS test response:', res);
      } catch (err) {
        console.error('CORS test failed:', err);
      }
    };

    fetchCsrfToken();
  }, []);

  const handleDownload = async () => {
    if (!csrfToken) {
      alert('CSRF token not loaded. Please refresh the page.');
      return;
    }

    setLoading(true);
    setError("");
    setSuccess("");
    
    try {
      const res = await fetch("http://localhost:8000/download", {
        method: "POST",
        headers: { 
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-CSRF-TOKEN": csrfToken
        },
        credentials: 'include',
        body: JSON.stringify({ url, format }),
      });
      
      if (!res.ok) {
        const errorText = await res.text();
        try {
          const errorData = JSON.parse(errorText);
          throw new Error(errorData.error || `Server error: ${res.status}`);
        } catch {
          throw new Error(errorText || `HTTP error! status: ${res.status}`);
        }
      }
      
      const data = await res.json();
      setSuccess(data.message);
      
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  const handleClear = () => {
    setUrl("");
    setError("");
    setSuccess("");
  };

  return (
    <div className="card">
      <h1 className="card-title">🎬 Smart Downloader</h1>

      {!csrfToken && (
        <div className="warning-message">
          ⚠️ Loading security token... {error && '(Check console for errors)'}
        </div>
      )}

      {error && (
        <div className="error-message">
          ⚠️ {error}
        </div>
      )}

      {success && (
        <div className="success-message">
          ✅ {success}
        </div>
      )}

      <div>
        <label className="label">Video / Audio Link</label>
        <input
          type="text"
          placeholder="Paste YouTube, Twitter, etc link..."
          className="input"
          value={url}
          onChange={(e) => setUrl(e.target.value)}
          disabled={loading}
        />
      </div>

      <div>
        <label className="label">Choose Format</label>
        <select
          className="select"
          value={format}
          onChange={(e) => setFormat(e.target.value)}
          disabled={loading}
        >
          <option value="mp4">🎥 MP4 (Video)</option>
          <option value="mp3">🎵 MP3 (Audio)</option>
        </select>
      </div>

      <div className="button-group">
        <button 
          onClick={handleDownload} 
          className="button download-btn"
          disabled={loading || !url}
        >
          {loading ? '⏳ Downloading...' : '⬇️ Start Download'}
        </button>
        
        <button 
          onClick={handleClear} 
          className="button clear-btn"
          disabled={loading}
        >
          🗑️ Clear
        </button>
      </div>

      <p className="footer">
        💡 Paste a valid link and enjoy your media!
      </p>
    </div>
  );
}

export default App;