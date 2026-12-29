import { cva } from 'class-variance-authority';

// Botões em pílula, mesmos raios e pesos da landing.
export const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 rounded-full border-2 font-semibold no-underline transition-[color,background-color,border-color,scale] duration-150 ease-out active:scale-[0.97] cursor-pointer disabled:cursor-not-allowed disabled:opacity-60 [&_svg]:size-[1.125em] [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary: 'border-brand bg-brand text-brand-ink hover:border-brand-hover hover:bg-brand-hover',
                outline: 'border-ink bg-surface text-ink hover:bg-ink hover:text-surface',
                quiet: 'border-field bg-surface text-ink hover:border-ink',
                danger: 'border-alert bg-alert text-white hover:border-alert-hover hover:bg-alert-hover',
                ghost: 'border-transparent bg-transparent text-ink hover:bg-ink/5',
            },
            size: {
                md: 'min-h-11 px-6 py-2.5 text-base',
                sm: 'min-h-11 px-4 py-2 text-sm',
                lg: 'min-h-12 px-7 py-3 text-base',
                icon: 'size-11 p-0',
            },
        },
        defaultVariants: { variant: 'primary', size: 'md' },
    },
);
