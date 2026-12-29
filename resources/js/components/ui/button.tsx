import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import type * as React from 'react';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14533D] focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50',
    {
        variants: {
            variant: {
                primary: 'bg-[#14533D] text-white hover:bg-[#0F402F] shadow-xs',
                accent: 'bg-[#B85D19] text-white hover:bg-[#9C4D14] shadow-xs',
                outline: 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                secondary: 'bg-slate-100 text-slate-800 hover:bg-slate-200',
                ghost: 'text-slate-700 hover:bg-slate-100',
                danger: 'bg-red-700 text-white hover:bg-red-800 shadow-xs',
            },
            size: {
                sm: 'h-8 px-3 text-xs',
                md: 'h-10 px-4 py-2',
                lg: 'h-11 px-5 text-base',
                icon: 'h-9 w-9',
            },
        },
        defaultVariants: {
            variant: 'primary',
            size: 'md',
        },
    },
);

export interface ButtonProps
    extends React.ButtonHTMLAttributes<HTMLButtonElement>,
        VariantProps<typeof buttonVariants> {
    asChild?: boolean;
}

export function Button({ className, variant, size, asChild = false, ...props }: ButtonProps) {
    const Comp = asChild ? Slot : 'button';

    return <Comp className={cn(buttonVariants({ variant, size, className }))} {...props} />;
}
