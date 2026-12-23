import { proxyToPhp } from "@/lib/php-runtime";

export const dynamic = "force-dynamic";
export const runtime = "nodejs";

export async function GET(request: Request) {
  return proxyToPhp(request);
}

export async function POST(request: Request) {
  return proxyToPhp(request);
}

export async function HEAD(request: Request) {
  return proxyToPhp(request);
}
