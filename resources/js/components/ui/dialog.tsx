import * as DialogPrimitive from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import type * as React from 'react';
import { cn } from '@/lib/utils';

export const Dialog = DialogPrimitive.Root;
export const DialogTrigger = DialogPrimitive.Trigger;
export const DialogClose = DialogPrimitive.Close;

export function DialogContent({
    className,
    children,
    title,
    description,
    maxWidth = 'max-w-2xl',
}: {
    className?: string;
    children: React.ReactNode;
    title: string;
    description?: string;
    maxWidth?: string;
}) {
    return (
        <DialogPrimitive.Portal>
            <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-slate-950/55 backdrop-blur-[1px] overscroll-contain" />
            <DialogPrimitive.Content
                className={cn(
                    'fixed left-1/2 top-1/2 z-50 w-[calc(100vw-2rem)] max-h-[90dvh] -translate-x-1/2 -translate-y-1/2 overflow-y-auto overscroll-contain rounded-xl border border-slate-200 bg-white p-6 shadow-xl focus:outline-none',
                    maxWidth,
                    className,
                )}
            >
                <div className="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
                    <div>
                        <DialogPrimitive.Title className="text-lg font-bold text-slate-900">
                            {title}
                        </DialogPrimitive.Title>
                        {description && (
                            <DialogPrimitive.Description className="mt-1 text-sm text-slate-600">
                                {description}
                            </DialogPrimitive.Description>
                        )}
                    </div>
                    <DialogPrimitive.Close
                        aria-label="Tutup dialog"
                        className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14533D]"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                    </DialogPrimitive.Close>
                </div>
                <div className="mt-4">{children}</div>
            </DialogPrimitive.Content>
        </DialogPrimitive.Portal>
    );
}
