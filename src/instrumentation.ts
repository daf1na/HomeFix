export async function register() {
  if (process.env.NEXT_RUNTIME === "nodejs") {
    const { ensurePhpServer } = await import("./lib/php-runtime");
    void ensurePhpServer().catch(() => {
      // Errors are recorded in php-runtime state and /tmp/homefix-php.log; retried on request.
    });
  }
}
