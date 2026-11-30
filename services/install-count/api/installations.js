const { createHash } = require('node:crypto');

const registry = 'baiglass:installations';
const uuidV4 = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

module.exports = async function installations(request, response) {
    response.setHeader('Cache-Control', 'no-store');
    if (request.method === 'GET') {
        response.setHeader('Access-Control-Allow-Origin', 'https://baipin.pw');
    }
    const commands = [];
    if (request.method === 'POST') {
        const body = request.body;
        if (!body || typeof body.installation_id !== 'string' || Object.keys(body).length !== 1
            || !uuidV4.test(body.installation_id)) {
            return response.status(400).json({ error: 'Invalid installation ID' });
        }
        const key = createHash('sha256').update(body.installation_id.toLowerCase()).digest('hex');
        commands.push(['SADD', registry, key]);
    } else if (request.method !== 'GET') {
        response.setHeader('Allow', 'GET, POST');
        return response.status(405).json({ error: 'Method not allowed' });
    }

    commands.push(['SCARD', registry]);
    const { UPSTASH_REDIS_REST_URL, UPSTASH_REDIS_REST_TOKEN, KV_REST_API_URL, KV_REST_API_TOKEN } = process.env;
    const [url, token] = UPSTASH_REDIS_REST_URL && UPSTASH_REDIS_REST_TOKEN
        ? [UPSTASH_REDIS_REST_URL, UPSTASH_REDIS_REST_TOKEN]
        : [KV_REST_API_URL, KV_REST_API_TOKEN];
    if (!url || !token) {
        return response.status(503).json({ error: 'Counter unavailable' });
    }
    try {
        const result = await fetch(new URL('/pipeline', url), {
            method: 'POST',
            headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' },
            body: JSON.stringify(commands),
            signal: AbortSignal.timeout(4000),
        });
        if (!result.ok) throw new Error('Redis request failed');
        const values = await result.json();
        const count = values.at(-1)?.result;
        if (values.length !== commands.length || values.some(item => item.error) || !Number.isSafeInteger(count) || count < 0) {
            throw new Error('Invalid Redis response');
        }
        return response.status(200).json({ count });
    } catch {
        return response.status(503).json({ error: 'Counter unavailable' });
    }
};
