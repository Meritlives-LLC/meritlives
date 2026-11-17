"use client";

import { useState } from "react";

type NewsImageProps = {
  src?: string | null;
  alt?: string;
  className?: string;
  loading?: "lazy" | "eager";
};

export default function NewsImage({
  src,
  alt = "",
  className = "",
  loading = "lazy",
}: NewsImageProps) {
  const [failedUrl, setFailedUrl] = useState<string | null>(null);

  const validSource = src?.trim() || "";
  const showImage = validSource !== "" && failedUrl !== validSource;

  if (!showImage) {
    return (
      <div
        role="img"
        aria-label={alt || "MERITLIVES News"}
        className={`${className} flex min-h-32 items-center justify-center bg-[#E8ECF3]`}
      >
        <div className="text-center">
          <div className="text-lg font-bold tracking-[0.12em] text-[#1A3BBF]">
            MERITLIVES
          </div>
          <div className="mt-1 text-xs font-semibold tracking-[0.3em] text-[#CC1111]">
            NEWS
          </div>
        </div>
      </div>
    );
  }

  return (
    <img
      src={validSource}
      alt={alt}
      loading={loading}
      className={className}
      onError={() => setFailedUrl(validSource)}
    />
  );
}
