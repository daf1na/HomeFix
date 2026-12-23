import type { Metadata } from "next";
import type { ReactNode } from "react";

export const metadata: Metadata = {
  title: "HOMEFIX · Çdo riparim fillon me mjeshtrin e duhur",
  description: "HOMEFIX – Platforma e shërbimeve shtëpiake (PHP 8 & MySQL).",
};

export default function RootLayout({ children }: { children: ReactNode }) {
  return (
    <html lang="sq">
      <body>{children}</body>
    </html>
  );
}
