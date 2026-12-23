import { NextResponse, type NextRequest } from "next/server";
import { proxyToPhp } from "@/lib/php-runtime";

/**
 * Transparent Node.js reverse proxy for the platform preview runner.
 * Routes every request (except /api/health) directly to the live PHP 8 + MySQL server.
 */
export async function proxy(request: NextRequest): Promise<Response> {
  const { pathname } = request.nextUrl;
  if (pathname === "/api/health" || pathname.startsWith("/_next/")) {
    return NextResponse.next();
  }
  return proxyToPhp(request);
}

export const config = {
  matcher: ["/:path*"],
};
