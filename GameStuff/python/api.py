from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
import subprocess
import json

app = FastAPI()

app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://127.0.0.1:8000", "http://localhost:8000"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

@app.get("/search-ai")
def search(query: str):
    try:
        result = subprocess.run(
            ["python", "search.py", query],
            capture_output=True,
            text=True,
            check=True
        )
        data = json.loads(result.stdout)
        return {"success": True, "results": data}
    except subprocess.CalledProcessError as e:
        # subprocess returned non-zero exit code
        return {"success": False, "error": e.stderr or str(e)}
    except json.JSONDecodeError as e:
        # search.py output wasn't valid JSON
        return {"success": False, "error": "Invalid JSON from search.py"}
    except Exception as e:
        return {"success": False, "error": str(e)}
