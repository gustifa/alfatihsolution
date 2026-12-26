import React, { useState, useEffect } from "react";
import { Head, Link, usePage } from "@inertiajs/react";
import { motion, AnimatePresence } from "framer-motion";
import Swal from "sweetalert2";
import Navbar from "@/Components/Navbar";
import Footer from "@/Components/Footer";
import PostThumbnail from "@/Components/PostThumbnail";
import CodeBlockViewer from "@/Components/CodeBlockViewer";
import CommentSection from "@/Components/CommentSection";
import MobileBottomNav from "./HomeSections/MobileBottomNav";
import TrackingModal from "./HomeSections/TrackingModal";
import ScrollToTop from "./HomeSections/ScrollToTop";
import { fadeInUp, staggerContainer } from "@/Components/Animations";

async function parseJsonSafely(res) {
  const text = await res.text();
  try {
    return JSON.parse(text);
  } catch {
    return null;
  }
}

function buildStorageUrl(raw, baseUrl, fallback) {
  if (!raw) return fallback;
  if (/^https?:\/\//i.test(raw)) return raw;
  const clean = String(raw).replace(/^\/+/, "");
  if (clean.startsWith("storage/")) {
    return `${baseUrl}/${clean}`;
  }
  return `${baseUrl}/storage/${clean}`;
}

export default function BeritaDetail({
  post,
  relatedPosts = [],
  comments = [],
  commentsCount = 0,
  flash = {},
  isLiked = false,
  isBookmarked = false,
}) {
  const { url, props } = usePage();
  const profil = props.profil || {};
  const namaPerusahaan = profil.nama || "Al-Fatih Solution";
  const isAuthenticated = Boolean(props.auth?.user);

  const baseUrl =
    typeof window !== "undefined"
      ? window.location.origin
      : props.appUrl || "https://alfatihsolution.com";

  const fullUrl = `${baseUrl}${url}`;
  const [currentUrl, setCurrentUrl] = useState(fullUrl);
  const [copied, setCopied] = useState(false);

  const [modalTracking, setModalTracking] = useState(false);
  const [noTiket, setNoTiket] = useState("");
  const [loadingTrack, setLoadingTrack] = useState(false);
  const [trackResult, setTrackResult] = useState(null);

  const [liked, setLiked] = useState(Boolean(isLiked ?? post?.is_liked));
  const [likesCount, setLikesCount] = useState(Number(post?.likes_count || 0));
  const [likeLoading, setLikeLoading] = useState(false);

  const [bookmarked, setBookmarked] = useState(
    Boolean(isBookmarked ?? post?.is_bookmarked)
  );
  const [bookmarkLoading, setBookmarkLoading] = useState(false);
  const [engagementNotice, setEngagementNotice] = useState(null);

  useEffect(() => {
    setCurrentUrl(
      typeof window !== "undefined" ? window.location.href : fullUrl
    );
  }, [url, fullUrl]);

  useEffect(() => {
    setLiked(Boolean(isLiked ?? post?.is_liked));
    setLikesCount(Number(post?.likes_count || 0));
    setBookmarked(Boolean(isBookmarked ?? post?.is_bookmarked));
  }, [post?.id, post?.likes_count, post?.is_liked, post?.is_bookmarked, isLiked, isBookmarked]);

  const getLoginUrl = () => {
    const redirectTo =
      typeof window !== "undefined"
        ? `${window.location.pathname}${window.location.search}`
        : url || "/berita";

    const baseLogin = props.auth?.loginUrl || "/admin/login";
    const separator = baseLogin.includes("?") ? "&" : "?";

    return `${baseLogin}${separator}redirect=${encodeURIComponent(redirectTo)}`;
  };

  const getCsrfToken = () => {
    if (typeof document === "undefined") return "";

    const metaToken = document
      .querySelector('meta[name="csrf-token"]')
      ?.getAttribute("content");
    if (metaToken) return metaToken;

    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : "";
  };

  const buildEngagementHeaders = () => {
    const token = getCsrfToken();

    return {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      ...(token ? { "X-CSRF-TOKEN": token, "X-XSRF-TOKEN": token } : {}),
    };
  };

  const showEngagementNotice = (message) => {
    setEngagementNotice(message);
    setTimeout(() => {
      setEngagementNotice((prev) => (prev === message ? null : prev));
    }, 2600);
  };

  const handleCheckTicket = async (e) => {
    e.preventDefault();

    if (!noTiket.trim()) {
      Swal.fire({
        icon: "warning",
        title: "Nomor Tiket Kosong",
        text: "Harap masukkan nomor tiket servis yang tertera di nota perbaikan Anda!",
        confirmButtonColor: "#2563eb",
      });
      return;
    }

    setLoadingTrack(true);
    setTrackResult(null);

    try {
      const token = getCsrfToken();
      const res = await fetch("/track-service", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": token,
        },
        body: JSON.stringify({ no_tiket: noTiket.trim() }),
      });

      const json = await parseJsonSafely(res);
      if (res.ok && json?.data) {
        setTrackResult(json.data);
        Swal.fire({
          icon: "success",
          title: "Tiket Ditemukan!",
          text: `Perangkat: ${json.data.perangkat} (${json.data.status_servis})`,
          timer: 2500,
          showConfirmButton: false,
        });
      } else {
        Swal.fire({
          icon: "error",
          title: "Tidak Ditemukan",
          text:
            json?.message ||
            "Nomor tiket tidak terdaftar dalam sistem data kami.",
          confirmButtonColor: "#2563eb",
        });
      }
    } catch {
      Swal.fire({
        icon: "error",
        title: "Gangguan Server",
        text: "Gagal terhubung ke sistem. Silakan coba beberapa saat lagi.",
        confirmButtonColor: "#2563eb",
      });
    } finally {
      setLoadingTrack(false);
    }
  };

  const handleToggleLike = async () => {
    if (!post?.slug || likeLoading) return;

    if (!isAuthenticated) {
      window.location.href = getLoginUrl();
      return;
    }

    setLikeLoading(true);
    try {
      const res = await fetch(`/berita/${post.slug}/like`, {
        method: "POST",
        headers: buildEngagementHeaders(),
        credentials: "same-origin",
      });

      if (res.status === 401) {
        window.location.href = getLoginUrl();
        return;
      }

      const data = await parseJsonSafely(res);
      if (!res.ok || !data) {
        throw new Error("Gagal memperbarui status suka.");
      }

      setLiked(Boolean(data.liked));
      if (typeof data.likes_count === "number") {
        setLikesCount(data.likes_count);
      }
      showEngagementNotice(data.liked ? "Artikel ditambahkan ke suka." : "Suka dibatalkan.");
    } catch (err) {
      console.error(err);
      showEngagementNotice("Tidak dapat memproses suka saat ini.");
    } finally {
      setLikeLoading(false);
    }
  };

  const handleToggleBookmark = async () => {
    if (!post?.slug || bookmarkLoading) return;

    if (!isAuthenticated) {
      window.location.href = getLoginUrl();
      return;
    }

    setBookmarkLoading(true);
    try {
      const res = await fetch(`/berita/${post.slug}/bookmark`, {
        method: "POST",
        headers: buildEngagementHeaders(),
        credentials: "same-origin",
      });

      if (res.status === 401) {
        window.location.href = getLoginUrl();
        return;
      }

      const data = await parseJsonSafely(res);
      if (!res.ok || !data) {
        throw new Error("Gagal memperbarui simpan artikel.");
      }

      setBookmarked(Boolean(data.bookmarked));
      showEngagementNotice(
        data.bookmarked
          ? "Artikel disimpan ke daftar bacaan."
          : "Artikel dihapus dari daftar bacaan."
      );
    } catch (err) {
      console.error(err);
      showEngagementNotice("Tidak dapat menyimpan artikel saat ini.");
    } finally {
      setBookmarkLoading(false);
    }
  };

  const rawDate = post?.published_at || post?.created_at;
  const parsedDate = rawDate ? new Date(rawDate) : null;
  const hasValidDate = parsedDate && !Number.isNaN(parsedDate.getTime());
  const tanggalFormat = hasValidDate
    ? parsedDate.toLocaleDateString("id-ID", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric",
      })
    : "";

  const fallbackLogo = profil.logo || `${baseUrl}/images/logo.png`;
  const hasFeaturedImage = Boolean(post?.featured_image);
  const gambarThumbnail = buildStorageUrl(
    post?.featured_image,
    baseUrl,
    fallbackLogo
  );

  const logoPublisher = fallbackLogo;

  const metaDeskripsi =
    post?.meta_description ||
    (post?.content
      ? post.content.replace(/<[^>]*>?/gm, "").substring(0, 160)
      : `Baca panduan dan artikel lengkap di ${namaPerusahaan}.`);

  const formatAuthorName = (rawName) => {
    if (!rawName) return `Tim Redaksi ${namaPerusahaan}`;
    return rawName
      .trim()
      .split(/\s+/)
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
      .join(" ");
  };
  const namaPenulis = formatAuthorName(post?.author?.name);

  const wordCount = post?.content
    ? post.content.replace(/<[^>]*>?/gm, " ").trim().split(/\s+/).length
    : 0;
  const readingTime =
    Number(post?.reading_time) > 0
      ? Number(post.reading_time)
      : Math.max(1, Math.ceil(wordCount / 200));

  const viewsCount = Number(post?.views_count || 0);
  const displayCommentsCount = Number(commentsCount || post?.comments_count || 0);

  const articleSchema = {
    "@context": "https://schema.org",
    "@type": "Article",
    mainEntityOfPage: {
      "@type": "WebPage",
      "@id": currentUrl,
    },
    headline: post?.meta_title || post?.title,
    description: metaDeskripsi,
    image: [gambarThumbnail],
    datePublished: hasValidDate ? parsedDate.toISOString() : undefined,
    dateModified: post?.updated_at
      ? new Date(post.updated_at).toISOString()
      : undefined,
    author: {
      "@type": "Person",
      name: namaPenulis,
    },
    publisher: {
      "@type": "Organization",
      name: namaPerusahaan,
      logo: {
        "@type": "ImageObject",
        url: logoPublisher,
      },
    },
  };

  const breadcrumbSchema = {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: [
      {
        "@type": "ListItem",
        position: 1,
        name: "Beranda",
        item: baseUrl,
      },
      {
        "@type": "ListItem",
        position: 2,
        name: "Blog & Tutorial",
        item: `${baseUrl}/berita`,
      },
      {
        "@type": "ListItem",
        position: 3,
        name: post?.title,
        item: currentUrl,
      },
    ],
  };

  const renderContentWithCodeBlocks = (htmlContent) => {
    if (!htmlContent) return null;

    let cleanedHtml = htmlContent;

    if (post?.featured_image) {
      const thumbFilename = post.featured_image.split("/").pop();
      if (thumbFilename) {
        const escapedName = thumbFilename.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        const dupFigureRegex = new RegExp(
          `<figure[^>]*>[\\s\\S]*?${escapedName}[\\s\\S]*?<\\/figure>`,
          "gi"
        );
        const dupImgRegex = new RegExp(`<img[^>]*${escapedName}[^>]*>`, "gi");
        cleanedHtml = cleanedHtml.replace(dupFigureRegex, "").replace(dupImgRegex, "");
      }
    }

    const decodeHtmlEntities = (str) => {
      if (typeof window !== "undefined") {
        const txt = document.createElement("textarea");
        txt.innerHTML = str;
        return txt.value;
      }
      return str
        .replace(/&lt;/g, "<")
        .replace(/&gt;/g, ">")
        .replace(/&amp;/g, "&")
        .replace(/&quot;/g, '"')
        .replace(/&#039;/g, "'");
    };

    const parts = cleanedHtml.split(/(<pre[\s\S]*?<\/pre>)/gi);

    return parts.map((part, index) => {
      if (!part) return null;

      if (part.toLowerCase().startsWith("<pre")) {
        const langMatch = part.match(/language-([a-zA-Z0-9_-]+)/i);
        const language = langMatch ? langMatch[1].toUpperCase() : "Script / Code";

        const rawCode = part
          .replace(/^<pre[^>]*>/i, "")
          .replace(/<\/pre>$/i, "")
          .replace(/^<code[^>]*>/i, "")
          .replace(/<\/code>$/i, "");

        const cleanCode = decodeHtmlEntities(rawCode).trim();

        return (
          <CodeBlockViewer
            key={`code-${index}`}
            code={cleanCode}
            language={language}
            defaultVisible={true}
          />
        );
      }

      return (
        <div
          key={`html-${index}`}
          dangerouslySetInnerHTML={{ __html: part }}
        />
      );
    });
  };

  const handleCopyLink = async () => {
    try {
      if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(currentUrl);
      }
      setCopied(true);
      setTimeout(() => setCopied(false), 2500);
    } catch {
      showEngagementNotice("Gagal menyalin tautan secara otomatis.");
    }
  };

  const handleNativeShare = async () => {
    if (navigator.share) {
      try {
        await navigator.share({
          title: post?.title,
          text: metaDeskripsi,
          url: currentUrl,
        });
      } catch (err) {
        console.log("Berbagi dibatalkan", err);
      }
    } else {
      handleCopyLink();
    }
  };

  const mergedFlash = {
    success: flash?.success ?? props.flash?.success ?? null,
    error: flash?.error ?? props.flash?.error ?? null,
  };

  return (
    <div className="bg-gray-50 min-h-screen font-sans text-gray-800 scroll-smooth relative overflow-hidden pb-24 lg:pb-0">
      <Head title={`${post?.meta_title || post?.title || "Artikel"} | ${namaPerusahaan}`}>
        <script type="application/ld+json">
          {JSON.stringify(articleSchema)}
        </script>
        <script type="application/ld+json">
          {JSON.stringify(breadcrumbSchema)}
        </script>
      </Head>

      <Navbar />

      <main className="max-w-4xl mx-auto mt-8 px-4 sm:px-6 lg:px-8 pb-20">
        <nav aria-label="Breadcrumb" className="mb-4 text-xs text-gray-500 flex items-center gap-2 flex-wrap">
          <Link href="/" className="hover:text-blue-600 transition">Beranda</Link>
          <span>/</span>
          <Link href="/berita" className="hover:text-blue-600 transition">Blog</Link>
          {post?.category && (
            <>
              <span>/</span>
              <Link
                href={`/berita?kategori=${post.category.slug}`}
                className="hover:text-blue-600 transition"
              >
                {post.category.name}
              </Link>
            </>
          )}
        </nav>

        <motion.article
          initial="hidden"
          animate="visible"
          variants={fadeInUp}
          className="bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100"
        >
          {hasFeaturedImage ? (
            <div className="h-64 sm:h-96 w-full bg-slate-900 relative group">
              <img
                src={gambarThumbnail}
                alt={post?.title || namaPerusahaan}
                className="w-full h-full object-cover opacity-90 transition-transform duration-700 group-hover:scale-105"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/45 to-transparent"></div>

              <div className="absolute top-6 left-6 z-10">
                <Link
                  href="/berita"
                  className="bg-slate-900/75 hover:bg-slate-900/95 backdrop-blur-md text-white px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold transition-all inline-flex items-center shadow-lg border border-white/20 hover:-translate-x-1"
                >
                  &larr; Semua Artikel
                </Link>
              </div>

              <div className="absolute bottom-0 left-0 p-6 sm:p-10 w-full">
                <div className="flex items-center gap-2 flex-wrap">
                  {post?.category ? (
                    <Link
                      href={`/berita?kategori=${post.category.slug}`}
                      className="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-3.5 py-1 rounded-full uppercase tracking-widest shadow-md transition"
                    >
                      {post.category.name}
                    </Link>
                  ) : (
                    <span className="bg-blue-600 text-white text-xs font-bold px-3.5 py-1 rounded-full uppercase tracking-widest shadow-md">
                      Tutorial & IT
                    </span>
                  )}
                  {Boolean(post?.is_featured) && (
                    <span className="bg-amber-500 text-white text-xs font-bold px-3 py-1 rounded-full shadow-md">
                      ★ Unggulan
                    </span>
                  )}
                </div>
                <h1 className="text-2xl sm:text-4xl md:text-5xl font-extrabold text-white mt-4 leading-tight drop-shadow-lg">
                  {post?.title}
                </h1>
              </div>
            </div>
          ) : (
            <div className="bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900 p-6 sm:p-10 relative overflow-hidden">
              <div className="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-blue-500/15 blur-2xl pointer-events-none" />
              <div className="relative z-10">
                <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
                  <Link
                    href="/berita"
                    className="bg-white/10 hover:bg-white/20 text-white px-4 py-2 rounded-full text-xs font-semibold transition-all inline-flex items-center border border-white/20"
                  >
                    &larr; Semua Artikel
                  </Link>
                  <div className="flex items-center gap-2 flex-wrap">
                    {post?.category ? (
                      <Link
                        href={`/berita?kategori=${post.category.slug}`}
                        className="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-3.5 py-1 rounded-full uppercase tracking-widest shadow-md transition"
                      >
                        {post.category.name}
                      </Link>
                    ) : (
                      <span className="bg-blue-600 text-white text-xs font-bold px-3.5 py-1 rounded-full uppercase tracking-widest shadow-md">
                        Tutorial & IT
                      </span>
                    )}
                    {Boolean(post?.is_featured) && (
                      <span className="bg-amber-500 text-white text-xs font-bold px-3 py-1 rounded-full shadow-md">
                        ★ Unggulan
                      </span>
                    )}
                  </div>
                </div>

                <h1 className="text-2xl sm:text-4xl font-extrabold text-white leading-tight">
                  {post?.title}
                </h1>
              </div>
            </div>
          )}

          <div className="px-6 sm:px-10 py-4 border-b border-gray-100 bg-gray-50 flex flex-wrap gap-4 md:gap-6 items-center justify-between text-xs sm:text-sm text-gray-600 font-medium">
            <div className="flex flex-wrap gap-4 md:gap-6 items-center">
              {tanggalFormat && (
                <div className="flex items-center">
                  <svg className="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                  <time dateTime={rawDate}>{tanggalFormat}</time>
                </div>
              )}

              <div className="flex items-center gap-1.5">
                <svg className="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>Ditulis oleh <strong className="text-slate-800">{namaPenulis}</strong></span>
              </div>

              <div className="flex items-center gap-1.5 text-slate-500">
                <svg className="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Estimasi baca {readingTime} menit</span>
              </div>
            </div>

            <div className="flex items-center gap-4 text-xs text-slate-500">
              <span className="inline-flex items-center gap-1" title="Jumlah dibaca">
                <svg className="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                {viewsCount.toLocaleString("id-ID")} views
              </span>

              {displayCommentsCount > 0 && (
                <span className="inline-flex items-center gap-1" title="Jumlah komentar">
                  <svg className="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                  </svg>
                  {displayCommentsCount.toLocaleString("id-ID")} komentar
                </span>
              )}
            </div>
          </div>

          <div className="p-6 sm:p-10">
            <div className="my-4 text-center overflow-hidden" aria-label="Advertisement" />

            <div
              className="prose prose-lg max-w-none text-gray-700 leading-relaxed prose-headings:text-slate-900 prose-headings:font-bold prose-a:text-blue-600 hover:prose-a:text-blue-800
                [&_h2]:text-2xl [&_h2]:sm:text-3xl [&_h2]:font-extrabold [&_h2]:text-slate-900 [&_h2]:mt-8 [&_h2]:mb-4 [&_h2]:leading-snug
                [&_h3]:text-xl [&_h3]:sm:text-2xl [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mt-6 [&_h3]:mb-3
                [&_h4]:text-lg [&_h4]:font-semibold [&_h4]:text-slate-800 [&_h4]:mt-4 [&_h4]:mb-2
                [&_p]:mb-4 [&_p]:leading-relaxed
                [&_a]:text-blue-600 [&_a]:underline hover:[&_a]:text-blue-800
                [&_blockquote]:border-l-4 [&_blockquote]:border-blue-500 [&_blockquote]:bg-blue-50/50 [&_blockquote]:py-2 [&_blockquote]:px-4 [&_blockquote]:my-6 [&_blockquote]:italic [&_blockquote]:text-slate-700 [&_blockquote]:rounded-r-lg
                [&_figure]:flex [&_figure]:flex-col [&_figure]:items-center [&_figure]:mx-auto [&_figure]:my-8 [&_figure]:text-center
                [&_img]:mx-auto [&_img]:rounded-2xl [&_img]:shadow-md [&_img]:my-6 [&_img]:max-w-full [&_img]:h-auto
                [&_figcaption]:mt-3 [&_figcaption]:text-sm [&_figcaption]:text-gray-500 [&_figcaption]:italic [&_figcaption]:text-center
                [&_ol]:list-decimal [&_ul]:list-disc [&_ol]:ml-6 [&_ul]:ml-6 [&_ol]:mb-4 [&_ul]:mb-4 [&_li]:mb-1.5
                [&_:not(pre)>code]:bg-slate-100 [&_:not(pre)>code]:text-pink-600 [&_:not(pre)>code]:px-1.5 [&_:not(pre)>code]:py-0.5 [&_:not(pre)>code]:rounded [&_:not(pre)>code]:text-sm [&_:not(pre)>code]:font-mono"
            >
              {renderContentWithCodeBlocks(post?.content)}
            </div>

            <div className="my-8 text-center overflow-hidden" aria-label="Advertisement" />

            <div className="mt-8 p-6 rounded-2xl bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
              <div>
                <h4 className="text-base font-bold text-slate-900">
                  Butuh Bantuan Pembuatan Aplikasi, Modul Ajar, atau Servis IT?
                </h4>
                <p className="text-xs sm:text-sm text-slate-600 mt-1">
                  Tim {namaPerusahaan} siap membantu kebutuhan digital sekolah, bisnis, maupun perbaikan perangkat Anda.
                </p>
              </div>
              <Link
                href="/#kontak"
                className="shrink-0 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition"
              >
                Konsultasi Gratis &rarr;
              </Link>
            </div>

            {post?.tags && post.tags.length > 0 && (
              <div className="mt-8 pt-6 border-t border-gray-100 flex flex-wrap items-center gap-2">
                <span className="text-sm font-semibold text-gray-500 mr-2">
                  Tag Terkait:
                </span>
                {post.tags.map((tag) => (
                  <span
                    key={tag.id}
                    className="px-3 py-1 bg-blue-50 text-blue-700 text-xs font-semibold rounded-full border border-blue-100 hover:bg-blue-100 transition"
                  >
                    #{tag.name}
                  </span>
                ))}
              </div>
            )}

            <div className="mt-8 pt-8 border-t border-gray-100">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div className="flex flex-wrap items-center gap-2.5">
                  <button
                    type="button"
                    onClick={handleToggleLike}
                    disabled={likeLoading}
                    aria-pressed={liked}
                    className={`inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition border shadow-sm disabled:opacity-60 ${
                      liked
                        ? "bg-rose-50 text-rose-600 border-rose-200 hover:bg-rose-100"
                        : "bg-white text-slate-700 border-slate-200 hover:bg-slate-50"
                    }`}
                  >
                    <svg className="w-4 h-4" fill={liked ? "currentColor" : "none"} stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <span>{liked ? "Disukai" : "Suka"}</span>
                    <span className="px-1.5 py-0.5 rounded-md bg-black/5 text-xs">
                      {likesCount.toLocaleString("id-ID")}
                    </span>
                  </button>

                  <button
                    type="button"
                    onClick={handleToggleBookmark}
                    disabled={bookmarkLoading}
                    aria-pressed={bookmarked}
                    className={`inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition border shadow-sm disabled:opacity-60 ${
                      bookmarked
                        ? "bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100"
                        : "bg-white text-slate-700 border-slate-200 hover:bg-slate-50"
                    }`}
                  >
                    <svg className="w-4 h-4" fill={bookmarked ? "currentColor" : "none"} stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                    </svg>
                    <span>{bookmarked ? "Tersimpan" : "Simpan"}</span>
                  </button>
                </div>

                <div>
                  <h4 className="text-sm font-bold text-gray-900 sm:text-right mb-2">
                    Bagikan Artikel Ini:
                  </h4>

                  <div className="flex flex-wrap items-center gap-2">
                    <a
                      href={`https://api.whatsapp.com/send?text=${encodeURIComponent((post?.title || "") + "\n\n" + currentUrl)}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      title="Bagikan ke WhatsApp"
                      className="w-10 h-10 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white flex items-center justify-center transition-all hover:scale-110 shadow-sm"
                    >
                      <svg className="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
                      </svg>
                    </a>

                    <a
                      href={`https://t.me/share/url?url=${encodeURIComponent(currentUrl)}&text=${encodeURIComponent(post?.title || "")}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      title="Bagikan ke Telegram"
                      className="w-10 h-10 rounded-xl bg-sky-500 hover:bg-sky-600 text-white flex items-center justify-center transition-all hover:scale-110 shadow-sm"
                    >
                      <svg className="w-5 h-5 fill-current" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z" />
                      </svg>
                    </a>

                    <a
                      href={`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(currentUrl)}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      title="Bagikan ke Facebook"
                      className="w-10 h-10 rounded-xl bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center transition-all hover:scale-110 shadow-sm"
                    >
                      <svg className="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.469h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.469h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                      </svg>
                    </a>

                    <a
                      href={`https://twitter.com/intent/tweet?url=${encodeURIComponent(currentUrl)}&text=${encodeURIComponent(post?.title || "")}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      title="Bagikan ke X"
                      className="w-10 h-10 rounded-xl bg-neutral-900 hover:bg-black text-white flex items-center justify-center transition-all hover:scale-110 shadow-sm"
                    >
                      <svg className="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.008 5.965h-1.969z" />
                      </svg>
                    </a>

                    <a
                      href={`https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(currentUrl)}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      title="Bagikan ke LinkedIn"
                      className="w-10 h-10 rounded-xl bg-[#0A66C2] hover:bg-[#084e96] text-white flex items-center justify-center transition-all hover:scale-110 shadow-sm"
                    >
                      <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24">
                        <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z" />
                      </svg>
                    </a>

                    <button
                      type="button"
                      onClick={handleCopyLink}
                      title="Salin Tautan"
                      className="relative w-10 h-10 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 flex items-center justify-center transition-all hover:scale-110 shadow-sm"
                    >
                      <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                      </svg>
                    </button>

                    <button
                      type="button"
                      onClick={handleNativeShare}
                      title="Lainnya"
                      className="w-10 h-10 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-600 flex items-center justify-center transition-all hover:scale-110 shadow-sm"
                    >
                      <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                      </svg>
                    </button>
                  </div>
                </div>
              </div>

              <AnimatePresence>
                {engagementNotice && (
                  <motion.div
                    initial={{ opacity: 0, y: 10 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -10 }}
                    className="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-blue-700 bg-blue-50 px-3.5 py-2 rounded-lg border border-blue-200 mr-2"
                  >
                    {engagementNotice}
                  </motion.div>
                )}

                {copied && (
                  <motion.div
                    initial={{ opacity: 0, y: 10 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -10 }}
                    className="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-emerald-600 bg-emerald-50 px-3.5 py-2 rounded-lg border border-emerald-200"
                  >
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                    </svg>
                    Tautan artikel berhasil disalin ke papan klip!
                  </motion.div>
                )}
              </AnimatePresence>
            </div>

            {post?.slug && (
              <CommentSection
                postSlug={post.slug}
                comments={comments}
                commentsCount={displayCommentsCount}
                flash={mergedFlash}
              />
            )}
          </div>
        </motion.article>

        {relatedPosts && relatedPosts.length > 0 && (
          <div className="mt-16">
            <div className="flex items-center justify-between mb-8">
              <div>
                <h3 className="text-xs font-bold text-blue-600 uppercase tracking-widest">
                  Rekomendasi Bacaan
                </h3>
                <h2 className="text-2xl font-bold text-gray-900 mt-1">
                  Artikel Terkait Lainnya
                </h2>
              </div>
              <Link
                href="/berita"
                className="text-sm font-semibold text-blue-600 hover:text-blue-700 transition"
              >
                Lihat Semua &rarr;
              </Link>
            </div>

            <motion.div
              initial="hidden"
              whileInView="visible"
              viewport={{ once: true }}
              variants={staggerContainer}
              className="grid grid-cols-1 md:grid-cols-3 gap-6"
            >
              {relatedPosts.map((item) => (
                <motion.div
                  key={item.id}
                  variants={fadeInUp}
                  className="bg-white rounded-2xl shadow-md overflow-hidden hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col group border border-gray-100"
                >
                  <Link
                    href={`/berita/${item.slug}`}
                    className="h-40 bg-slate-900 overflow-hidden relative block"
                  >
                    <PostThumbnail
                      image={item.featured_image}
                      title={item.title}
                      category={item.category?.name}
                      companyName={namaPerusahaan}
                      className="w-full h-full object-cover group-hover:scale-110 transition duration-500"
                    />
                    {item.category && item.featured_image && (
                      <span className="absolute top-2.5 left-2.5 px-2.5 py-0.5 bg-blue-600/90 backdrop-blur-sm text-white text-[10px] font-bold rounded-full uppercase tracking-wider">
                        {item.category.name}
                      </span>
                    )}
                  </Link>

                  <div className="p-5 flex flex-col flex-grow">
                    <p className="text-[11px] font-semibold text-gray-400 uppercase mb-2">
                      {new Date(item.published_at || item.created_at).toLocaleDateString("id-ID", {
                        day: "numeric",
                        month: "short",
                        year: "numeric",
                      })}
                    </p>

                    <h4 className="text-base font-bold text-gray-900 mb-2 line-clamp-2 group-hover:text-blue-600 transition">
                      <Link href={`/berita/${item.slug}`}>{item.title}</Link>
                    </h4>

                    <p className="text-gray-500 text-xs line-clamp-2 mb-4 flex-grow">
                      {item.meta_description ||
                        `Baca panduan selengkapnya di blog ${namaPerusahaan}.`}
                    </p>

                    <Link
                      href={`/berita/${item.slug}`}
                      className="text-xs font-bold text-blue-600 group-hover:text-blue-800 flex items-center gap-1 mt-auto"
                    >
                      Baca Selengkapnya
                      <svg className="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                      </svg>
                    </Link>
                  </div>
                </motion.div>
              ))}
            </motion.div>
          </div>
        )}
      </main>

      <Footer />
      <ScrollToTop />

      <TrackingModal
        isOpen={modalTracking}
        onClose={() => setModalTracking(false)}
        noTiket={noTiket}
        setNoTiket={setNoTiket}
        onCheckTicket={handleCheckTicket}
        loadingTrack={loadingTrack}
        trackResult={trackResult}
      />

      <MobileBottomNav onOpenTracking={() => setModalTracking(true)} />
    </div>
  );
}