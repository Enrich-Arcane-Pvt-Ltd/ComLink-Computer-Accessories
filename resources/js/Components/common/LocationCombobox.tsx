import React, { useEffect, useMemo, useRef, useState } from "react";
import { ChevronDown, Search } from "lucide-react";

interface LocationComboboxProps {
    id?: string;
    value: string;
    onChange: (value: string) => void;
    options: string[];
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    className?: string;
}

export default function LocationCombobox({
    id,
    value,
    onChange,
    options,
    placeholder = "Select or type...",
    required = false,
    disabled = false,
    className = "",
}: LocationComboboxProps) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState(value || "");
    const containerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        setQuery(value || "");
    }, [value]);

    useEffect(() => {
        const handleClickOutside = (e: MouseEvent) => {
            if (containerRef.current && !containerRef.current.contains(e.target as Node)) {
                setOpen(false);
            }
        };
        document.addEventListener("mousedown", handleClickOutside);
        return () => document.removeEventListener("mousedown", handleClickOutside);
    }, []);

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return options.slice(0, 60);
        return options.filter((opt) => opt.toLowerCase().includes(q)).slice(0, 60);
    }, [options, query]);

    return (
        <div ref={containerRef} className={`relative ${className}`}>
            <div className="relative">
                <input
                    id={id}
                    type="text"
                    required={required}
                    disabled={disabled}
                    value={query}
                    onFocus={() => setOpen(true)}
                    onChange={(e) => {
                        const next = e.target.value;
                        setQuery(next);
                        onChange(next);
                        setOpen(true);
                    }}
                    placeholder={placeholder}
                    autoComplete="off"
                    className="w-full rounded-xl border border-border bg-bg/80 pl-3.5 pr-9 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors disabled:opacity-50"
                />
                <button
                    type="button"
                    tabIndex={-1}
                    disabled={disabled}
                    onClick={() => setOpen((prev) => !prev)}
                    className="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted hover:text-fg cursor-pointer"
                    aria-label="Toggle options"
                >
                    <ChevronDown className={`w-4 h-4 transition-transform ${open ? "rotate-180" : ""}`} />
                </button>
            </div>

            {open && !disabled && (
                <div className="absolute z-40 mt-1.5 w-full max-h-56 overflow-y-auto rounded-xl border border-border bg-card shadow-xl py-1">
                    {filtered.length > 0 ? (
                        filtered.map((opt) => {
                            const isSelected = opt.toLowerCase() === value.trim().toLowerCase();
                            return (
                                <button
                                    key={opt}
                                    type="button"
                                    onMouseDown={(e) => {
                                        e.preventDefault();
                                        setQuery(opt);
                                        onChange(opt);
                                        setOpen(false);
                                    }}
                                    className={`w-full text-left px-3.5 py-2 text-xs transition-colors cursor-pointer flex items-center justify-between ${
                                        isSelected
                                            ? "bg-accent/15 text-accent font-semibold"
                                            : "text-fg hover:bg-muted/15"
                                    }`}
                                >
                                    <span>{opt}</span>
                                </button>
                            );
                        })
                    ) : (
                        <div className="px-3.5 py-2 text-xs text-muted flex items-center gap-1.5">
                            <Search className="w-3.5 h-3.5" />
                            <span>No preset match — using "{query}"</span>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
