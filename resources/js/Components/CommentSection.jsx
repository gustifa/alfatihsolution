import React, { useRef, useState } from 'react';
import { router, useForm, usePage } from '@inertiajs/react';

export default function CommentSection({ postSlug, comments = [], commentsCount = 0, flash = {} }) {
    const { auth } = usePage().props;
    const currentUser = auth?.user ?? null;
    const [replyTo, setReplyTo] = useState(null);
    const textareaRef = useRef(null);

    const { data, setData, post, processing, reset, errors } = useForm({
        body: '',
        parent_id: null,
    });

    const currentPath = typeof window !== 'undefined' ? window.location.pathname : `/berita/${postSlug}`;
    const googleLoginUrl = `/auth/google/redirect?redirect=${encodeURIComponent(currentPath)}`;
    const csrfToken =
        typeof document !== 'undefined'
            ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            : '';

    const handleReplyClick = (comment) => {
        setReplyTo(comment);
        setData('parent_id', comment.id);
        setTimeout(() => textareaRef.current?.focus(), 0);
    };

    const cancelReply = () => {
        setReplyTo(null);
        setData('parent_id', null);
    };

    const handleLogout = (e) => {
        e.preventDefault();
        router.post('/auth/logout', { _token: csrfToken });
    };

    const submit = (e) => {
        e.preventDefault();
        post(`/berita/${postSlug}/comments`, {
            preserveScroll: true,
            onSuccess: () => {
                reset('body', 'parent_id');
                setReplyTo(null);
            },
        });
    };

    return (
        <section className="mt-10 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div className="flex items-center justify-between border-b border-slate-100 pb-4">
                <h2 className="text-lg font-bold text-slate-900">
                    Diskusi &amp; Komentar ({commentsCount})
                </h2>

                {currentUser && (
                    <form method="post" action="/auth/logout" onSubmit={handleLogout}>
                        <input type="hidden" name="_token" value={csrfToken} />
                        <button
                            type="submit"
                            className="text-xs font-medium text-slate-500 hover:text-rose-600 cursor-pointer"
                        >
                            Keluar ({currentUser.name})
                        </button>
                    </form>
                )}
            </div>

            {flash?.success && (
                <div className="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {flash.success}
                </div>
            )}

            {flash?.error && (
                <div className="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {flash.error}
                </div>
            )}

            {!currentUser ? (
                <div className="mt-5 flex flex-col items-start justify-between gap-4 rounded-xl bg-slate-50 p-5 sm:flex-row sm:items-center">
                    <div>
                        <p className="text-sm font-semibold text-slate-800">
                            Ingin bertanya atau berdiskusi tentang artikel ini?
                        </p>
                        <p className="mt-1 text-xs text-slate-500">
                            Masuk dengan akun Google untuk mencegah spam. Komentar akan tampil setelah moderasi.
                        </p>
                    </div>
                    <a
                        href={googleLoginUrl}
                        className="inline-flex shrink-0 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm hover:bg-slate-50"
                    >
                        <span>Masuk dengan Google</span>
                    </a>
                </div>
            ) : (
                <form onSubmit={submit} className="mt-5 space-y-3">
                    <div className="flex items-center gap-2.5 text-xs text-slate-600">
                        {currentUser.avatar && (
                            <img
                                src={currentUser.avatar}
                                alt={currentUser.name}
                                className="h-7 w-7 rounded-full object-cover"
                                referrerPolicy="no-referrer"
                                onError={(e) => {
                                    e.currentTarget.style.display = 'none';
                                }}
                            />
                        )}
                        <span>
                            Berkomentar sebagai <strong>{currentUser.name}</strong>
                        </span>
                    </div>

                    {replyTo && (
                        <div className="flex items-center justify-between rounded-lg bg-indigo-50 px-3 py-2 text-xs text-indigo-800">
                            <span>
                                Membalas komentar <strong>{replyTo.user?.name || 'Pengguna'}</strong>
                            </span>
                            <button
                                type="button"
                                onClick={cancelReply}
                                className="font-semibold underline cursor-pointer"
                            >
                                Batal
                            </button>
                        </div>
                    )}

                    <textarea
                        ref={textareaRef}
                        rows={3}
                        value={data.body}
                        onChange={(e) => setData('body', e.target.value)}
                        placeholder="Tulis pertanyaan, tanggapan, atau catatan teknis Anda..."
                        className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none"
                    />

                    {errors.body && <p className="text-xs text-rose-600">{errors.body}</p>}

                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60 cursor-pointer"
                        >
                            {processing ? 'Mengirim...' : 'Kirim Komentar'}
                        </button>
                    </div>
                </form>
            )}

            <div className="mt-6 space-y-4">
                {comments.length === 0 ? (
                    <p className="text-sm text-slate-500">Belum ada komentar yang disetujui untuk artikel ini.</p>
                ) : (
                    comments.map((comment) => (
                        <div key={comment.id} className="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-2.5">
                                    {comment.user?.avatar && (
                                        <img
                                            src={comment.user.avatar}
                                            alt={comment.user.name}
                                            className="h-8 w-8 rounded-full object-cover"
                                            referrerPolicy="no-referrer"
                                            onError={(e) => {
                                                e.currentTarget.style.display = 'none';
                                            }}
                                        />
                                    )}
                                    <span className="text-sm font-semibold text-slate-900">
                                        {comment.user?.name || 'Pengguna'}
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => handleReplyClick(comment)}
                                    className="text-xs font-medium text-indigo-600 hover:underline cursor-pointer"
                                >
                                    Balas
                                </button>
                            </div>

                            <p className="mt-2.5 whitespace-pre-line text-sm text-slate-700">{comment.body}</p>

                            {Array.isArray(comment.replies) && comment.replies.length > 0 && (
                                <div className="mt-3 space-y-2.5 border-l-2 border-indigo-200 pl-4">
                                    {comment.replies.map((reply) => (
                                        <div key={reply.id} className="rounded-lg bg-white p-3">
                                            <p className="text-xs font-semibold text-slate-900">
                                                {reply.user?.name || 'Pengguna'}
                                            </p>
                                            <p className="mt-1 whitespace-pre-line text-xs text-slate-700">
                                                {reply.body}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    ))
                )}
            </div>
        </section>
    );
}