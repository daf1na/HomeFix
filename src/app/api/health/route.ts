import { db } from "@/db";
import { ensurePhpServer, getPhpStatus, isPhpHealthy } from "@/lib/php-runtime";
import { sql } from "drizzle-orm";

export const dynamic = "force-dynamic";
export const runtime = "nodejs";

export async function GET() {
  try {
    await db.execute(sql`select 1`);
    const phpOk = await isPhpHealthy(500);
    if (!phpOk) {
      void ensurePhpServer().catch(() => {});
    }
    const status = getPhpStatus();
    return Response.json({
      ok: true,
      php: phpOk ? "ready" : status.state,
    });
  } catch {
    return Response.json({ ok: false }, { status: 500 });
  }
}
