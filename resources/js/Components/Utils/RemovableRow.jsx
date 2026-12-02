import { useEffect, useRef } from "react";
import PropTypes from "prop-types";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import CancelButton from "@/Components/Buttons/CancelButton";
import useDisclosure from "@/hooks/useDisclosure";
import { ROW_ACTION } from "@/Components/Utils/rowAction";

// A person with a "Retirer" link that asks for confirmation in place.
// The caller moves the focus once the row is gone (see onConfirm).
export default function RemovableRow({
    avatar,
    name,
    details,
    canRemove = true,
    onConfirm,
    processing = false,
}) {
    const { isOpen, open, close, triggerRef } = useDisclosure();
    const questionRef = useRef(null);

    useEffect(() => {
        if (isOpen) {
            questionRef.current?.focus();
        }
    }, [isOpen]);

    return (
        <li className="flex flex-wrap items-center gap-x-3 gap-y-2 py-3">
            {avatar}
            {isOpen ? (
                <>
                    <p
                        ref={questionRef}
                        tabIndex={-1}
                        className="min-w-0 flex-1 basis-40 break-words text-sm focus:outline-none"
                    >
                        Retirer <span className="font-semibold">{name}</span> ?
                    </p>
                    <div className="ml-auto flex items-center">
                        <CancelButton onClick={close} disabled={processing} />
                        <PrimaryButton
                            type="button"
                            size="small"
                            onClick={onConfirm}
                            disabled={processing}
                        >
                            Retirer
                        </PrimaryButton>
                    </div>
                </>
            ) : (
                <>
                    <span className="min-w-0 flex-1">
                        <span className="block break-words text-gray-900">
                            {name}
                        </span>
                        {details && (
                            <span className="block text-sm text-gray-500">
                                {details}
                            </span>
                        )}
                    </span>
                    {canRemove && (
                        <button
                            ref={triggerRef}
                            type="button"
                            onClick={open}
                            aria-label={`Retirer ${name}`}
                            className={ROW_ACTION}
                        >
                            Retirer
                        </button>
                    )}
                </>
            )}
        </li>
    );
}

RemovableRow.propTypes = {
    avatar: PropTypes.node.isRequired,
    name: PropTypes.string.isRequired,
    details: PropTypes.node,
    canRemove: PropTypes.bool,
    onConfirm: PropTypes.func.isRequired,
    processing: PropTypes.bool,
};
