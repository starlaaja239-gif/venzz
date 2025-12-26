fetch("http://localhost/api/endpoint.php", {
  headers: {
    "X-API-KEY": "API_KEY_KAMU"
  }
})
.then(res => res.json())
.then(data => console.log(data));