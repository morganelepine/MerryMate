import { toast } from "sonner";

const buildShareMessage = (list) =>
    `Voici le lien vers ma liste : ${route("lists.show", list.id)}\nCode secret : ${list.private_code}`;

// Native share sheet when there is one, clipboard otherwise.
export const shareText = async (text, copiedMessage) => {
    if (navigator.share) {
        try {
            await navigator.share({ text });
        } catch (error) {
            // The visitor closing the native share sheet isn't an error.
            if (error?.name !== "AbortError") {
                toast.error("Oops, une erreur est survenue.");
            }
        }

        return;
    }

    try {
        await navigator.clipboard.writeText(text);
        toast.success(copiedMessage);
    } catch {
        toast.error("Oops, une erreur est survenue.");
    }
};

export const shareList = (list) =>
    shareText(buildShareMessage(list), "Lien et code copiés !");
