import { spawn, type ChildProcess } from "node:child_process";
import fs from "node:fs";
import http from "node:http";
import path from "node:path";

const PHP_HOST = "127.0.0.1";
const PHP_PORT = Number(process.env.PHP_PORT || 8080);
const ROOT_DIR = process.cwd();
const PHP_LOG = "/tmp/homefix-php.log";

type RuntimeState = "idle" | "starting" | "ready" | "error";

interface PhpBridgeGlobal {
  child: ChildProcess | null;
  starting: Promise<void> | null;
  state: RuntimeState;
  lastError: string | null;
  signalsBound: boolean;
}

const g = globalThis as typeof globalThis & { __homefixPhp?: PhpBridgeGlobal };

function getState(): PhpBridgeGlobal {
  if (!g.__homefixPhp) {
    g.__homefixPhp = {
      child: null,
      starting: null,
      state: "idle",
      lastError: null,
      signalsBound: false,
    };
  }
  return g.__homefixPhp;
}

export function getPhpStatus(): { state: RuntimeState; error: string | null; port: number } {
  const s = getState();
  return { state: s.state, error: s.lastError, port: PHP_PORT };
}

export function isPhpHealthy(timeoutMs = 1200): Promise<boolean> {
  return new Promise((resolve) => {
    const req = http.get(
      {
        hostname: PHP_HOST,
        port: PHP_PORT,
        path: "/__php_health",
        timeout: timeoutMs,
      },
      (res) => {
        res.resume();
        resolve(res.statusCode === 200);
      }
    );
    req.on("timeout", () => {
      req.destroy();
      resolve(false);
    });
    req.on("error", () => resolve(false));
  });
}

function runSetupScript(): Promise<void> {
  return new Promise((resolve, reject) => {
    const script = path.join(ROOT_DIR, "scripts", "start-php.sh");
    const logFd = fs.openSync(PHP_LOG, "a");
    const proc = spawn("bash", [script, "--setup-only"], {
      cwd: ROOT_DIR,
      env: {
        ...process.env,
        DB_HOST: process.env.DB_HOST || "127.0.0.1",
        DB_PORT: process.env.DB_PORT || "3306",
        DB_NAME: process.env.DB_NAME || "homefix_db",
        DB_USER: process.env.DB_USER || "homefix",
        DB_PASS: process.env.DB_PASS || "homefix",
      },
      stdio: ["ignore", logFd, logFd],
    });
    proc.on("error", (err) => {
      fs.closeSync(logFd);
      reject(err);
    });
    proc.on("close", (code) => {
      fs.closeSync(logFd);
      if (code === 0) resolve();
      else reject(new Error(`Përgatitja e PHP/MySQL dështoi (kodi ${code}).`));
    });
  });
}

function bindShutdownSignals(): void {
  const s = getState();
  if (s.signalsBound) return;
  s.signalsBound = true;
  const stop = () => {
    const pid = s.child?.pid;
    if (pid) {
      try {
        process.kill(-pid, "SIGTERM");
      } catch {
        try {
          s.child?.kill("SIGTERM");
        } catch {
          // ignore
        }
      }
    }
  };
  process.once("exit", stop);
  process.once("SIGTERM", () => {
    stop();
    process.exit(0);
  });
  process.once("SIGINT", () => {
    stop();
    process.exit(0);
  });
}

export async function ensurePhpServer(): Promise<void> {
  const s = getState();
  if (await isPhpHealthy(800)) {
    s.state = "ready";
    s.lastError = null;
    return;
  }
  if (s.starting) {
    return s.starting;
  }

  s.state = "starting";
  s.lastError = null;

  s.starting = (async () => {
    try {
      await runSetupScript();

      if (await isPhpHealthy(800)) {
        s.state = "ready";
        return;
      }

      bindShutdownSignals();
      const logFd = fs.openSync(PHP_LOG, "a");
      const router = path.join(ROOT_DIR, "router.php");
      const child = spawn(
        "php",
        [
          "-d",
          "upload_max_filesize=4M",
          "-d",
          "post_max_size=8M",
          "-d",
          "display_errors=0",
          "-S",
          `${PHP_HOST}:${PHP_PORT}`,
          "-t",
          ROOT_DIR,
          router,
        ],
        {
          cwd: ROOT_DIR,
          env: {
            ...process.env,
            PHP_CLI_SERVER_WORKERS: process.env.PHP_CLI_SERVER_WORKERS || "4",
            APP_ENV: process.env.APP_ENV || "local",
            APP_DEBUG: process.env.APP_DEBUG || "false",
            COOKIE_SAMESITE: process.env.COOKIE_SAMESITE || "None",
            DB_HOST: process.env.DB_HOST || "127.0.0.1",
            DB_PORT: process.env.DB_PORT || "3306",
            DB_NAME: process.env.DB_NAME || "homefix_db",
            DB_USER: process.env.DB_USER || "homefix",
            DB_PASS: process.env.DB_PASS || "homefix",
          },
          detached: true,
          stdio: ["ignore", logFd, logFd],
        }
      );
      child.unref();
      fs.closeSync(logFd);

      s.child = child;
      child.on("exit", () => {
        if (s.child === child) {
          s.child = null;
          if (s.state === "ready") s.state = "idle";
        }
      });

      for (let i = 0; i < 60; i++) {
        if (await isPhpHealthy(500)) {
          s.state = "ready";
          s.lastError = null;
          return;
        }
        await new Promise((r) => setTimeout(r, 150));
      }
      throw new Error("Serveri PHP nuk u përgjigj në kohë.");
    } catch (err) {
      s.state = "error";
      s.lastError = err instanceof Error ? err.message : String(err);
      throw err;
    } finally {
      s.starting = null;
    }
  })();

  return s.starting;
}

const HOP_BY_HOP = new Set([
  "connection",
  "keep-alive",
  "proxy-authenticate",
  "proxy-authorization",
  "te",
  "trailer",
  "transfer-encoding",
  "upgrade",
]);

function loadingHtml(error: string | null): string {
  const title = error ? "Serveri PHP po riniset" : "Duke nisur HOMEFIX (PHP 8 & MySQL)…";
  const subtitle = error
    ? "Mjedisi PHP/MySQL hasi një vonesë gjatë nisjes. Faqja do të rifreskohet automatikisht."
    : "Po përgatitet serveri PHP 8 dhe baza e të dhënave MySQL (homefix_db). Ju lutemi prisni disa sekonda.";
  return `<!doctype html><html lang="sq"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>HOMEFIX · Duke u nisur</title>
<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#F5F6F8;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#253746;padding:24px}
.card{max-width:460px;background:#fff;border:1px solid #E3E9ED;border-radius:20px;padding:36px;text-align:center;box-shadow:0 10px 30px -12px rgba(21,59,80,.18)}
.spin{width:42px;height:42px;border:4px solid #E9F3F1;border-top-color:#1B998B;border-radius:50%;margin:0 auto 20px;animation:s .9s linear infinite}
@keyframes s{to{transform:rotate(360deg)}}h1{font-size:1.3rem;color:#153B50;margin:0 0 8px}p{color:#718096;font-size:.95rem;line-height:1.6;margin:0}</style></head>
<body><div class="card"><div class="spin"></div><h1>${title}</h1><p>${subtitle}</p></div>
<script>setInterval(async()=>{try{const r=await fetch('/api/health',{cache:'no-store'});const j=await r.json();if(j.php==='ready')location.reload();}catch{}},2000);</script></body></html>`;
}

export async function proxyToPhp(request: Request): Promise<Response> {
  const ready = await Promise.race([
    ensurePhpServer().then(() => true).catch(() => false),
    new Promise<boolean>((resolve) => setTimeout(() => resolve(false), 6000)),
  ]);

  if (!ready) {
    const status = getPhpStatus();
    const accept = request.headers.get("accept") || "";
    if (accept.includes("application/json")) {
      return Response.json(
        { ok: false, message: "Serveri PHP po niset. Provoni përsëri pas pak sekondash." },
        { status: 503, headers: { "Retry-After": "3" } }
      );
    }
    return new Response(loadingHtml(status.error), {
      status: 503,
      headers: {
        "Content-Type": "text/html; charset=utf-8",
        "Cache-Control": "no-store",
        "Retry-After": "3",
      },
    });
  }

  const reqUrl = new URL(request.url);
  const method = request.method.toUpperCase();
  const hasBody = method !== "GET" && method !== "HEAD";
  const bodyBuf = hasBody ? Buffer.from(await request.arrayBuffer()) : null;

  const outHeaders: http.OutgoingHttpHeaders = {};
  request.headers.forEach((value, key) => {
    const lower = key.toLowerCase();
    if (HOP_BY_HOP.has(lower) || lower === "content-length" || lower === "host" || lower === "accept-encoding") {
      return;
    }
    outHeaders[lower] = value;
  });

  const forwardedHost =
    request.headers.get("x-forwarded-host")?.split(",")[0]?.trim() ||
    request.headers.get("host")?.split(",")[0]?.trim() ||
    reqUrl.host;
  const forwardedProto =
    request.headers.get("x-forwarded-proto")?.split(",")[0]?.trim() ||
    (reqUrl.protocol === "https:" ? "https" : "http");

  outHeaders["host"] = forwardedHost;
  outHeaders["x-forwarded-host"] = forwardedHost;
  outHeaders["x-forwarded-proto"] = forwardedProto;
  if (!outHeaders["x-forwarded-for"]) {
    outHeaders["x-forwarded-for"] = "127.0.0.1";
  }
  if (bodyBuf !== null) {
    outHeaders["content-length"] = String(bodyBuf.byteLength);
  }

  return new Promise<Response>((resolve) => {
    const upstream = http.request(
      {
        hostname: PHP_HOST,
        port: PHP_PORT,
        path: reqUrl.pathname + reqUrl.search,
        method,
        headers: outHeaders,
        timeout: 30000,
      },
      (res) => {
        const chunks: Buffer[] = [];
        res.on("data", (chunk: Buffer) => chunks.push(chunk));
        res.on("end", () => {
          const status = res.statusCode || 502;
          const headers = new Headers();

          for (const [key, val] of Object.entries(res.headers)) {
            if (val === undefined) continue;
            const lower = key.toLowerCase();
            if (HOP_BY_HOP.has(lower) || lower === "content-encoding" || lower === "host") continue;

            if (lower === "set-cookie") {
              const cookies = Array.isArray(val) ? val : [val];
              for (const c of cookies) {
                const patched =
                  forwardedProto === "https" && /samesite=none/i.test(c) && !/partitioned/i.test(c)
                    ? `${c}; Partitioned`
                    : c;
                headers.append("set-cookie", patched);
              }
              continue;
            }

            const strVal = Array.isArray(val) ? val.join(", ") : val;
            if (lower === "location") {
              const cleaned = strVal.replace(`http://${PHP_HOST}:${PHP_PORT}`, "") || "/";
              const origin = `${forwardedProto}://${forwardedHost}`;
              try {
                headers.set("location", new URL(cleaned, origin).toString());
              } catch {
                headers.set("location", origin + "/");
              }
            } else {
              headers.set(key, strVal);
            }
          }

          const raw = Buffer.concat(chunks);
          const isRedirect = status >= 300 && status < 400;
          const noBody = method === "HEAD" || status === 204 || status === 304 || (isRedirect && raw.byteLength === 0);
          if (!noBody) {
            headers.set("content-length", String(raw.byteLength));
          } else {
            headers.delete("content-length");
          }
          resolve(new Response(noBody ? null : raw, { status, headers }));
        });
      }
    );

    upstream.on("timeout", () => {
      upstream.destroy(new Error("Timeout"));
    });

    upstream.on("error", () => {
      resolve(
        new Response(loadingHtml("Lidhja me serverin PHP u ndërpre."), {
          status: 502,
          headers: { "Content-Type": "text/html; charset=utf-8", "Cache-Control": "no-store" },
        })
      );
    });

    if (bodyBuf !== null && bodyBuf.byteLength > 0) {
      upstream.write(bodyBuf);
    }
    upstream.end();
  });
}
