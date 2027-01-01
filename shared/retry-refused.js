// Shared by BNSBot and AUCBot. Only a 429 is retried: after any other failure Laravel may already have applied the request.
async function retryRefused(send) {
  for (let tries = 1; ; tries++) {
    const res = await send();
    if (res.ok) return res;
    if (res.status !== 429) throw new Error(`HTTP ${res.status}: ${(await res.text()).slice(0, 500)}`);
    if (tries === 6) {
      console.error(`❌ Gave up after ${tries} tries, too many requests: ${res.url}`);
      throw new Error('HTTP 429');
    }
    await new Promise((resolve) => setTimeout(resolve, 15000)); // 75 s in total, longer than the one-minute limit
  }
}

module.exports = { retryRefused };
