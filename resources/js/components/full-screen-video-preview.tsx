import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';

export type PreviewVideo = {
    src: string;
    title: string;
    poster?: string;
};

export function FullScreenVideoPreview({
    video,
    onClose,
}: {
    video: PreviewVideo | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={video !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <DialogContent
                className="top-0 left-0 flex h-dvh w-screen max-w-none translate-x-0 translate-y-0 items-center justify-center rounded-none border-0 bg-black p-0 text-white shadow-none sm:max-w-none [&_[data-slot=dialog-close]]:top-5 [&_[data-slot=dialog-close]]:right-5 [&_[data-slot=dialog-close]]:z-10 [&_[data-slot=dialog-close]]:bg-black/60 [&_[data-slot=dialog-close]]:p-2 [&_[data-slot=dialog-close]]:text-white [&_[data-slot=dialog-close]]:opacity-100"
                onClick={(event) => {
                    if (event.target === event.currentTarget) {
                        onClose();
                    }
                }}
            >
                <DialogTitle className="sr-only">
                    {video ? `${video.title} video` : 'Video preview'}
                </DialogTitle>
                {video && (
                    <video
                        src={video.src}
                        poster={video.poster}
                        title={`${video.title} video`}
                        controls
                        autoPlay
                        playsInline
                        className="h-dvh w-screen bg-black object-contain"
                    >
                        Your browser does not support video playback.
                    </video>
                )}
            </DialogContent>
        </Dialog>
    );
}
