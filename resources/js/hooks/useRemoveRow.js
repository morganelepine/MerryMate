import { useForm } from "@inertiajs/react";
import { toast } from "sonner";

// Deletes the item behind a RemovableRow. The row is then gone,
// so the focus lands on a heading that stays (focusId).
export default function useRemoveRow(url, { successMessage, focusId }) {
    const { delete: destroy, processing } = useForm();

    const remove = () =>
        destroy(url, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(successMessage);
                document.getElementById(focusId)?.focus();
            },
            onError: () => toast.error("Oops, une erreur est survenue."),
        });

    return { remove, processing };
}
