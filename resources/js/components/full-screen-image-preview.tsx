import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';

export type PreviewImage = {
    src: string;
    alt: string;
};

export function FullScreenImagePreview({
    image,
    onClose,
}: {
    image: PreviewImage | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={image !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <DialogContent
                className="top-0 left-0 flex h-dvh w-screen max-w-none translate-x-0 translate-y-0 items-center justify-center rounded-none border-0 bg-black/95 p-4 text-white shadow-none sm:max-w-none [&_[data-slot=dialog-close]]:top-5 [&_[data-slot=dialog-close]]:right-5 [&_[data-slot=dialog-close]]:z-10 [&_[data-slot=dialog-close]]:bg-black/60 [&_[data-slot=dialog-close]]:p-2 [&_[data-slot=dialog-close]]:text-white [&_[data-slot=dialog-close]]:opacity-100"
                onClick={(event) => {
                    if (event.target === event.currentTarget) {
                        onClose();
                    }
                }}
            >
                <DialogTitle className="sr-only">
                    {image ? `${image.alt} image preview` : 'Image preview'}
                </DialogTitle>
                {image && (
                    <>
                        <img
                            src={image.src}
                            alt={image.alt}
                            className="max-h-[calc(100dvh-5rem)] max-w-[calc(100vw-2rem)] object-contain"
                        />
                        <div className="absolute right-4 bottom-4 left-4 text-center text-sm font-medium text-white/90">
                            {image.alt}
                        </div>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
