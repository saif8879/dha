import type { ImgHTMLAttributes } from 'react';

export default function AppLogoIcon({ className, ...props }: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/images/dhanode_mark.png"
            alt="Dhanode Logo"
            className={`object-contain ${className ?? 'size-8'}`}
            {...props}
        />
    );
}
