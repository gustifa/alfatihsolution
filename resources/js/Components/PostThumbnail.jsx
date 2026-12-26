import React, { useEffect, useState } from "react";

function resolveThumbnailUrl(raw) {
  if (!raw || typeof raw !== "string") return null;
  const trimmed = raw.trim();
  if (!trimmed) return null;
  if (/^https?:\/\//i.test(trimmed)) return trimmed;

  const clean = trimmed.replace(/^\/+/, "");
  if (clean.startsWith("storage/")) {
    return `/${clean}`;
  }
  return `/storage/${clean}`;
}

export default function PostThumbnail({
  image,
  title = "Artikel IT",
  category = null,
  companyName = "Al-Fatih Solution",
  className = "w-full h-full object-cover",
}) {
  const [imgError, setImgError] = useState(false);
  const src = resolveThumbnailUrl(image);

  useEffect(() => {
    setImgError(false);
  }, [image]);

  if (src && !imgError) {
    return (
      <img
        src={src}
        alt={title}
        className={className}
        loading="lazy"
        onError={() => setImgError(true)}
      />
    );
  }

  return (
    <div className="w-full h-full bg-gradient-to-br from-slate-900 via-blue-900 to-indigo-800 p-6 flex flex-col justify-between relative overflow-hidden select-none">
      <div className="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-blue-500/20 blur-xl" />
      <div className="absolute -left-8 -bottom-8 w-28 h-28 rounded-full bg-indigo-400/20 blur-xl" />

      <div className="relative z-10 flex items-center justify-between">
        <span className="text-[10px] font-bold tracking-widest uppercase text-blue-200/90 bg-white/10 px-2.5 py-1 rounded-md backdrop-blur-sm">
          {category || companyName}
        </span>
        <span className="text-white/40 text-lg font-mono" aria-hidden="true">
          &lt;/&gt;
        </span>
      </div>

      <p className="relative z-10 text-white font-bold text-sm sm:text-base line-clamp-2 leading-snug drop-shadow">
        {title}
      </p>
    </div>
  );
}