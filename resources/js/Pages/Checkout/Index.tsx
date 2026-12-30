import React, { useState, useEffect, useRef, useMemo } from "react";
import { Head, Link, router } from "@inertiajs/react";
import AppLayout from "@/Layouts/AppLayout";
import { useCart } from "@/contexts/CartContext";
import { formatPrice } from "@/utils/currency";
import LocationCombobox from "@/Components/common/LocationCombobox";
import { useSriLankaLocations } from "@/hooks/useSriLankaLocations";
import {
    CreditCard,
    Banknote,
    ShieldCheck,
    Truck,
    Lock,
    ShoppingBag,
    ArrowLeft,
    CheckCircle2,
    AlertCircle,
    User,
    Mail,
    Phone,
    MapPin,
    Building,
    Globe,
    Loader2,
} from "lucide-react";
import { toast } from "sonner";
import axios from "axios";

declare global {
    interface Window {
        Stripe?: any;
    }
}

interface CheckoutPrefillData {
    name: string;
    email: string;
    phone: string;
    secondary_phone: string;
    address_line_1: string;
    address_line_2: string;
    city: string;
    state: string;
    postal_code: string;
    country: string;
}

interface ShippingConfig {
    mode: "free" | "fixed" | "city_wise";
    fixedFee: number;
    cityFees: Record<string, number>;
    codMaxOrderAmount: number;
    codFee: number;
}

interface CheckoutProps {
    prefill: CheckoutPrefillData;
    stripeKey: string;
    shippingConfig: ShippingConfig;
}

export default function CheckoutIndex({ prefill, stripeKey, shippingConfig }: CheckoutProps) {
    return (
        <AppLayout>
            <CheckoutContent prefill={prefill} stripeKey={stripeKey} shippingConfig={shippingConfig} />
        </AppLayout>
    );
}

function CheckoutContent({ prefill, stripeKey, shippingConfig }: CheckoutProps) {
    const { items, totalPrice, clearCart, totalItems } = useCart();
    const { provincesMap, provinceList, getCitiesForProvince } = useSriLankaLocations();

    // Form state prefilled from profile
    const [name, setName] = useState(prefill?.name || "");
    const [email, setEmail] = useState(prefill?.email || "");
    const [phone, setPhone] = useState(prefill?.phone || "");
    const [secondaryPhone, setSecondaryPhone] = useState(prefill?.secondary_phone || "");

    const [addressLine1, setAddressLine1] = useState(prefill?.address_line_1 || "");
    const [addressLine2, setAddressLine2] = useState(prefill?.address_line_2 || "");
    const [city, setCity] = useState(prefill?.city || "");
    const [state, setState] = useState(prefill?.state || "");
    const [postalCode, setPostalCode] = useState(prefill?.postal_code || "");
    const [country, setCountry] = useState(prefill?.country || "Sri Lanka");

    // Payment method & Stripe states
    const [paymentMethodType, setPaymentMethodType] = useState<"online" | "cod">("online");
    const [stripe, setStripe] = useState<any>(null);
    const [elements, setElements] = useState<any>(null);
    const [cardElement, setCardElement] = useState<any>(null);
    const [stripeLoaded, setStripeLoaded] = useState(false);
    const [cardError, setCardError] = useState<string | null>(null);
    const [isProcessing, setIsProcessing] = useState(false);

    const cardContainerRef = useRef<HTMLDivElement>(null);

    const shippingFee = useMemo(() => {
        const mode = shippingConfig?.mode ?? "free";
        if (mode === "free") return 0;
        if (mode === "fixed") return Number(shippingConfig?.fixedFee ?? 0);
        const key = city.trim().toLowerCase();
        if (key && shippingConfig?.cityFees && shippingConfig.cityFees[key] !== undefined) {
            return Number(shippingConfig.cityFees[key]);
        }
        return Number(shippingConfig?.fixedFee ?? 0);
    }, [shippingConfig, city]);

    const codFee = paymentMethodType === "cod" ? Number(shippingConfig?.codFee ?? 0) : 0;
    const isCodAllowed = useMemo(() => {
        const maxCod = Number(shippingConfig?.codMaxOrderAmount ?? 0);
        if (maxCod <= 0) return true;
        return totalPrice + shippingFee + Number(shippingConfig?.codFee ?? 0) <= maxCod;
    }, [shippingConfig, totalPrice, shippingFee]);

    useEffect(() => {
        if (!isCodAllowed && paymentMethodType === "cod") {
            setPaymentMethodType("online");
        }
    }, [isCodAllowed, paymentMethodType]);

    const finalTotal = totalPrice + shippingFee + codFee;

    // Load Stripe.js library
    useEffect(() => {
        if (window.Stripe) {
            initializeStripe();
            return;
        }

        const script = document.createElement("script");
        script.src = "https://js.stripe.com/v3/";
        script.async = true;
        script.onload = () => {
            initializeStripe();
        };
        document.body.appendChild(script);

        return () => {
            // cleanup if needed
        };
    }, [stripeKey]);

    const initializeStripe = () => {
        if (!window.Stripe || !stripeKey) return;
        const stripeInstance = window.Stripe(stripeKey);
        setStripe(stripeInstance);

        const elementsInstance = stripeInstance.elements();
        setElements(elementsInstance);
        setStripeLoaded(true);
    };

    // Mount Card Element once Stripe elements is ready and Online Payment is active
    useEffect(() => {
        if (paymentMethodType !== "online" || !elements || !cardContainerRef.current) {
            setCardElement(null);
            return;
        }

        // Customize card element style for dark/light themes
        const card = elements.create("card", {
            style: {
                base: {
                    color: "#f8fafc",
                    fontFamily: '"Outfit", sans-serif',
                    fontSmoothing: "antialiased",
                    fontSize: "14px",
                    "::placeholder": {
                        color: "#94a3b8",
                    },
                },
                invalid: {
                    color: "#ef4444",
                    iconColor: "#ef4444",
                },
            },
            hidePostalCode: true,
        });

        card.mount(cardContainerRef.current);
        card.on("change", (event: any) => {
            if (event.error) {
                setCardError(event.error.message);
            } else {
                setCardError(null);
            }
        });

        setCardElement(card);

        return () => {
            card.destroy();
        };
    }, [elements, paymentMethodType]);

    const handlePayNow = async (e: React.FormEvent) => {
        e.preventDefault();

        // 1. Validation
        if (!name.trim()) {
            toast.error("Please enter your User Name.");
            return;
        }
        if (!email.trim()) {
            toast.error("Please enter a valid Email Address.");
            return;
        }
        if (!phone.trim()) {
            toast.error("Please enter your Primary Phone Number.");
            return;
        }
        if (!addressLine1.trim()) {
            toast.error("Please enter your Street Address.");
            return;
        }
        if (!city.trim()) {
            toast.error("Please enter your City / Town.");
            return;
        }
        if (items.length === 0) {
            toast.error("Your cart is empty. Please add items to checkout.");
            return;
        }

        if (paymentMethodType === "online" && (!stripe || !cardElement)) {
            toast.error("Payment system is still initializing. Please wait a moment.");
            return;
        }

        setIsProcessing(true);
        setCardError(null);

        try {
            let confirmedPaymentIntentId: string | null = null;

            if (paymentMethodType === "online") {
                // 2. Request PaymentIntent from backend
                let clientSecret = "";
                let paymentIntentId = "";
                try {
                    const intentRes = await axios.post("/checkout/payment-intent", {
                        amount: finalTotal,
                        email: email.trim(),
                        name: name.trim(),
                    });
                    clientSecret = intentRes.data.clientSecret;
                    paymentIntentId = intentRes.data.paymentIntentId;
                } catch (intentErr: any) {
                    console.error("PaymentIntent Error:", intentErr);
                    const errMsg =
                        intentErr.response?.data?.error ||
                        intentErr.response?.data?.message ||
                        "Could not initialize payment gateway with server. Please try again.";
                    setCardError(errMsg);
                    toast.error(errMsg);
                    setIsProcessing(false);
                    return;
                }

                // 3. Confirm card payment with Stripe
                const { error: stripeError, paymentIntent } = await stripe.confirmCardPayment(
                    clientSecret,
                    {
                        payment_method: {
                            card: cardElement,
                            billing_details: {
                                name: name.trim(),
                                email: email.trim(),
                                phone: phone.trim(),
                                address: {
                                    line1: addressLine1.trim(),
                                    line2: addressLine2.trim() || undefined,
                                    city: city.trim(),
                                    state: state.trim() || undefined,
                                    postal_code: postalCode.trim() || undefined,
                                    country: "LK",
                                },
                            },
                        },
                    },
                );

                if (stripeError) {
                    setCardError(stripeError.message || "Card verification failed.");
                    toast.error(stripeError.message || "Payment unsuccessful. Please check card details.");
                    setIsProcessing(false);
                    return;
                }

                confirmedPaymentIntentId = paymentIntent?.id || paymentIntentId;
            }

            // 4. Send completed order to backend
            try {
                const orderRes = await axios.post("/checkout/process-order", {
                    customer_name: name.trim(),
                    customer_email: email.trim(),
                    customer_phone: phone.trim(),
                    customer_secondary_phone: secondaryPhone.trim() || null,
                    shipping_address_line_1: addressLine1.trim(),
                    shipping_address_line_2: addressLine2.trim() || null,
                    shipping_city: city.trim(),
                    shipping_state: state.trim() || null,
                    shipping_postal_code: postalCode.trim() || null,
                    shipping_country: country.trim() || "Sri Lanka",
                    items: items.map((i) => ({
                        productId: i.productId,
                        variantId: i.variantId,
                        color: i.color,
                        name: i.name,
                        price: i.price,
                        quantity: i.quantity,
                        image: i.image,
                    })),
                    subtotal: totalPrice,
                    shipping_fee: shippingFee + codFee,
                    discount_amount: 0,
                    total_amount: finalTotal,
                    payment_method_type: paymentMethodType,
                    payment_intent_id: confirmedPaymentIntentId,
                });

                if (orderRes.data.success) {
                    clearCart();
                    toast.success(
                        paymentMethodType === "cod"
                            ? "COD Order placed! Confirmation & tracking details sent to your email."
                            : "Payment successful! Order confirmation & tracking details sent to your email."
                    );
                    router.visit(orderRes.data.redirect_url || "/orders");
                } else {
                    toast.error("Order recording encountered an issue. Please contact support.");
                    setIsProcessing(false);
                }
            } catch (orderErr: any) {
                console.error("Order Recording Error:", orderErr);
                const errMsg =
                    orderErr.response?.data?.error ||
                    orderErr.response?.data?.message ||
                    "Payment was processed, but order recording encountered an error. Please contact support.";
                setCardError(errMsg);
                toast.error(errMsg);
                setIsProcessing(false);
            }
        } catch (err: any) {
            console.error(err);
            const errMsg =
                err.response?.data?.error ||
                err.response?.data?.message ||
                "Failed to process transaction. Please try again.";
            setCardError(errMsg);
            toast.error(errMsg);
            setIsProcessing(false);
        }
    };

    if (items.length === 0) {
        return (
            <div className="min-h-[70vh] bg-bg flex items-center justify-center px-4 py-16">
                <div className="text-center max-w-md w-full bg-card p-8 rounded-3xl border border-border shadow-lg">
                    <div className="w-16 h-16 rounded-2xl bg-accent/10 text-accent flex items-center justify-center mx-auto mb-4">
                        <ShoppingBag className="w-8 h-8" />
                    </div>
                    <h2 className="text-xl font-bold font-display uppercase tracking-wide text-fg mb-2">
                        Your Cart is Empty
                    </h2>
                    <p className="text-xs text-muted mb-6">
                        There are no products in your shopping cart to checkout.
                    </p>
                    <Link
                        href="/shop"
                        className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-accent text-accent-fg font-bold text-xs uppercase tracking-wider hover:opacity-90 transition-all shadow-md"
                    >
                        <ArrowLeft className="w-4 h-4" />
                        <span>Return to Shop</span>
                    </Link>
                </div>
            </div>
        );
    }

    return (
        <>
            <Head title="Secure Checkout" />

            <div className="min-h-screen bg-bg text-fg py-8 sm:py-12">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="mb-8 flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-border/70">
                        <div>
                            <div className="flex items-center gap-2 text-xs text-muted mb-2">
                                <Link href="/cart" className="hover:text-accent transition-colors flex items-center gap-1">
                                    <ArrowLeft className="w-3.5 h-3.5" />
                                    <span>Back to Shopping Cart</span>
                                </Link>
                            </div>
                            <h1 className="text-2xl sm:text-3xl font-black font-display uppercase tracking-tight text-fg flex items-center gap-3">
                                <Lock className="w-7 h-7 text-emerald-500" />
                                Secure Checkout
                            </h1>
                            <p className="text-xs text-muted mt-1">
                                Complete your customer details and payment to finalize your official hardware order.
                            </p>
                            {!prefill?.email && (
                                <div className="mt-3 inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-accent/10 border border-accent/25 text-accent text-xs font-medium">
                                    <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                                    <span>Fast Guest Checkout — No account required! Your order tracking, PDF receipt & refund link will be emailed to you.</span>
                                </div>
                            )}
                        </div>
                    </div>

                    <form onSubmit={handlePayNow} className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        {/* ==================================================== */}
                        {/* LEFT COLUMN: CUSTOMER DETAILS & SHIPPING FORM        */}
                        {/* ==================================================== */}
                        <div className="lg:col-span-7 space-y-6">
                            {/* Section 1: User Information */}
                            <div className="rounded-2xl border border-border/80 bg-card p-6 shadow-sm">
                                <div className="flex items-center justify-between mb-5 pb-3 border-b border-border/50">
                                    <div className="flex items-center gap-2.5">
                                        <div className="w-8 h-8 rounded-lg bg-accent/10 text-accent flex items-center justify-center">
                                            <User className="w-4 h-4" />
                                        </div>
                                        <h2 className="font-display font-extrabold text-base uppercase tracking-wide text-fg">
                                            1. User Information
                                        </h2>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    {/* User Name */}
                                    <div className="sm:col-span-2">
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            User Name <span className="text-rose-500">*</span>
                                        </label>
                                        <div className="relative">
                                            <User className="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2" />
                                            <input
                                                type="text"
                                                required
                                                value={name}
                                                onChange={(e) => setName(e.target.value)}
                                                placeholder="e.g. Pasindu Senanayake"
                                                className="w-full rounded-xl border border-border bg-bg/80 pl-10 pr-3.5 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors"
                                            />
                                        </div>
                                    </div>

                                    {/* Email Address */}
                                    <div className="sm:col-span-2">
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            Email Address <span className="text-rose-500">*</span>
                                        </label>
                                        <div className="relative">
                                            <Mail className="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2" />
                                            <input
                                                type="email"
                                                required
                                                value={email}
                                                onChange={(e) => setEmail(e.target.value)}
                                                placeholder="e.g. customer@example.com"
                                                className="w-full rounded-xl border border-border bg-bg/80 pl-10 pr-3.5 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors"
                                            />
                                        </div>
                                    </div>

                                    {/* Primary Phone */}
                                    <div>
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            Primary Phone <span className="text-rose-500">*</span>
                                        </label>
                                        <div className="relative">
                                            <Phone className="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2" />
                                            <input
                                                type="tel"
                                                required
                                                value={phone}
                                                onChange={(e) => setPhone(e.target.value)}
                                                placeholder="e.g. +94 77 123 4567"
                                                className="w-full rounded-xl border border-border bg-bg/80 pl-10 pr-3.5 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors"
                                            />
                                        </div>
                                    </div>

                                    {/* Secondary Phone (Optional) */}
                                    <div>
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            Secondary Phone (Optional)
                                        </label>
                                        <div className="relative">
                                            <Phone className="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2" />
                                            <input
                                                type="tel"
                                                value={secondaryPhone}
                                                onChange={(e) => setSecondaryPhone(e.target.value)}
                                                placeholder="e.g. +94 11 234 5678"
                                                className="w-full rounded-xl border border-border bg-bg/80 pl-10 pr-3.5 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* Section 2: Delivery & Shipping Address */}
                            <div className="rounded-2xl border border-border/80 bg-card p-6 shadow-sm">
                                <div className="flex items-center justify-between mb-5 pb-3 border-b border-border/50">
                                    <div className="flex items-center gap-2.5">
                                        <div className="w-8 h-8 rounded-lg bg-accent/10 text-accent flex items-center justify-center">
                                            <MapPin className="w-4 h-4" />
                                        </div>
                                        <h2 className="font-display font-extrabold text-base uppercase tracking-wide text-fg">
                                            2. Delivery & Shipping Address
                                        </h2>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    {/* Street Address */}
                                    <div className="sm:col-span-2">
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            Street Address <span className="text-rose-500">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            required
                                            value={addressLine1}
                                            onChange={(e) => setAddressLine1(e.target.value)}
                                            placeholder="e.g. 142 Galle Road, Bambalapitiya"
                                            className="w-full rounded-xl border border-border bg-bg/80 px-3.5 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors"
                                        />
                                    </div>

                                    {/* Apartment, Suite, Unit, etc. (Optional) */}
                                    <div className="sm:col-span-2">
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            Apartment, Suite, Unit, etc. (Optional)
                                        </label>
                                        <input
                                            type="text"
                                            value={addressLine2}
                                            onChange={(e) => setAddressLine2(e.target.value)}
                                            placeholder="e.g. Level 4, Suite 402"
                                            className="w-full rounded-xl border border-border bg-bg/80 px-3.5 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors"
                                        />
                                    </div>

                                    {/* State / Province FIRST */}
                                    <div>
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            State / Province <span className="text-rose-500">*</span>
                                        </label>
                                        <LocationCombobox
                                            id="checkout_state"
                                            required
                                            value={state}
                                            onChange={(val) => {
                                                setState(val);
                                                if (val && provincesMap[val] && !provincesMap[val].includes(city)) {
                                                    setCity("");
                                                }
                                            }}
                                            options={provinceList}
                                            placeholder="Select or type Province"
                                        />
                                    </div>

                                    {/* City / Town SECOND */}
                                    <div>
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            City / Town <span className="text-rose-500">*</span>
                                        </label>
                                        <LocationCombobox
                                            id="checkout_city"
                                            required
                                            value={city}
                                            onChange={(val) => setCity(val)}
                                            options={getCitiesForProvince(state)}
                                            placeholder="Select or type City"
                                        />
                                    </div>

                                    {/* Postal Code */}
                                    <div>
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            Postal Code
                                        </label>
                                        <input
                                            type="text"
                                            value={postalCode}
                                            onChange={(e) => setPostalCode(e.target.value)}
                                            placeholder="e.g. 00400"
                                            className="w-full rounded-xl border border-border bg-bg/80 px-3.5 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors"
                                        />
                                    </div>

                                    {/* Country */}
                                    <div>
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted mb-1.5">
                                            Country
                                        </label>
                                        <input
                                            type="text"
                                            value={country}
                                            onChange={(e) => setCountry(e.target.value)}
                                            placeholder="e.g. Sri Lanka"
                                            className="w-full rounded-xl border border-border bg-bg/80 px-3.5 py-2.5 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent transition-colors"
                                        />
                                    </div>
                                </div>
                            </div>

                            {/* Section 3: Payment Method (Online Payment vs Cash on Delivery) */}
                            <div className="rounded-2xl border border-cyan-500/30 bg-card p-6 shadow-sm relative overflow-hidden">
                                <div className="absolute top-0 right-0 w-32 h-32 bg-cyan-500/10 rounded-full blur-2xl pointer-events-none" />

                                <div className="flex items-center justify-between mb-5 pb-3 border-b border-border/50">
                                    <div className="flex items-center gap-2.5">
                                        <div className="w-8 h-8 rounded-lg bg-cyan-500/15 text-cyan-400 flex items-center justify-center">
                                            <CreditCard className="w-4 h-4" />
                                        </div>
                                        <div>
                                            <h2 className="font-display font-extrabold text-base uppercase tracking-wide text-fg">
                                                3. Payment Method
                                            </h2>
                                            <p className="text-[11px] text-muted">
                                                Choose Online Card Payment or Cash on Delivery
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                {/* Payment Method Selector */}
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                                    <button
                                        type="button"
                                        onClick={() => setPaymentMethodType("online")}
                                        className={`p-4 rounded-xl border text-left transition-all cursor-pointer flex items-start gap-3 ${
                                            paymentMethodType === "online"
                                                ? "border-accent bg-accent/10 ring-1 ring-accent"
                                                : "border-border bg-bg/50 hover:border-accent/50"
                                        }`}
                                    >
                                        <CreditCard className={`w-5 h-5 shrink-0 mt-0.5 ${paymentMethodType === "online" ? "text-accent" : "text-muted"}`} />
                                        <div>
                                            <div className="text-xs font-bold text-fg">Online Payment</div>
                                            <div className="text-[11px] text-muted mt-0.5">Visa, MasterCard via Stripe</div>
                                        </div>
                                    </button>

                                    <button
                                        type="button"
                                        disabled={!isCodAllowed}
                                        onClick={() => isCodAllowed && setPaymentMethodType("cod")}
                                        className={`p-4 rounded-xl border text-left transition-all flex items-start gap-3 ${
                                            !isCodAllowed
                                                ? "border-border/50 bg-bg/20 opacity-50 cursor-not-allowed"
                                                : paymentMethodType === "cod"
                                                  ? "border-amber-500 bg-amber-500/10 ring-1 ring-amber-500 cursor-pointer"
                                                  : "border-border bg-bg/50 hover:border-amber-500/50 cursor-pointer"
                                        }`}
                                    >
                                        <Banknote className={`w-5 h-5 shrink-0 mt-0.5 ${paymentMethodType === "cod" ? "text-amber-500" : "text-muted"}`} />
                                        <div>
                                            <div className="text-xs font-bold text-fg">Cash on Delivery</div>
                                            <div className="text-[11px] text-muted mt-0.5">
                                                {isCodAllowed
                                                    ? "Pay cash when courier delivers"
                                                    : `Max COD limit: ${formatPrice(shippingConfig.codMaxOrderAmount)}`}
                                            </div>
                                        </div>
                                    </button>
                                </div>

                                {paymentMethodType === "online" ? (
                                    <div className="space-y-3">
                                        <label className="block text-xs font-bold uppercase tracking-wider text-muted">
                                            Card Details (Number, Expiry, CVC) <span className="text-rose-500">*</span>
                                        </label>
                                        <div className="p-3.5 rounded-xl border border-border bg-slate-900/90 focus-within:border-accent focus-within:ring-1 focus-within:ring-accent transition-all">
                                            <div ref={cardContainerRef} id="card-element" className="min-h-[24px]" />
                                        </div>

                                        {cardError && (
                                            <div className="flex items-center gap-2 p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-500 text-xs">
                                                <AlertCircle className="w-4 h-4 shrink-0" />
                                                <span>{cardError}</span>
                                            </div>
                                        )}
                                    </div>
                                ) : (
                                    <div className="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-fg space-y-1">
                                        <div className="font-bold text-amber-500">Cash on Delivery Selected</div>
                                        <p className="text-muted text-[11px]">
                                            Please keep <strong>{formatPrice(finalTotal)}</strong> ready in cash when the courier arrives at your delivery address.
                                        </p>
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* ==================================================== */}
                        {/* RIGHT COLUMN: ORDER SUMMARY & PAY NOW BUTTON        */}
                        {/* ==================================================== */}
                        <div className="lg:col-span-5 space-y-6">
                            <div className="rounded-2xl border border-border/80 bg-card p-6 shadow-sm sticky top-24">
                                <h2 className="font-display font-extrabold text-base uppercase tracking-wide text-fg mb-4 pb-3 border-b border-border/50 flex items-center justify-between">
                                    <span>Order Summary</span>
                                    <span className="text-xs text-muted font-normal">
                                        {totalItems} {totalItems === 1 ? "unit" : "units"} ({items.length} {items.length === 1 ? "product" : "products"})
                                    </span>
                                </h2>

                                {/* Product Items List */}
                                <div className="divide-y divide-border/40 max-h-72 overflow-y-auto pr-1 mb-5">
                                    {items.map((item) => (
                                        <div key={item.id} className="py-3 flex items-center gap-3">
                                            <div className="w-14 h-14 rounded-xl overflow-hidden bg-bg border border-border shrink-0 flex items-center justify-center p-1">
                                                <img
                                                    src={item.image || "/images/placeholder.png"}
                                                    alt={item.name}
                                                    className="w-full h-full object-cover rounded-lg"
                                                />
                                            </div>
                                            <div className="min-w-0 flex-1">
                                                <h4 className="text-xs font-semibold text-fg truncate">
                                                    {item.name}
                                                </h4>
                                                <p className="text-[11px] text-muted mt-0.5">
                                                    {formatPrice(item.price)} × {item.quantity}
                                                </p>
                                            </div>
                                            <span className="text-xs font-bold text-fg shrink-0">
                                                {formatPrice(item.price * item.quantity)}
                                            </span>
                                        </div>
                                    ))}
                                </div>

                                {/* Price Breakdown */}
                                <div className="space-y-2.5 pt-3 border-t border-border/60 text-xs">
                                    <div className="flex justify-between text-muted">
                                        <span>Subtotal</span>
                                        <span className="font-semibold text-fg">{formatPrice(totalPrice)}</span>
                                    </div>
                                    <div className="flex justify-between text-muted">
                                        <span>Courier Delivery{city ? ` (${city})` : ""}</span>
                                        {shippingFee > 0 ? (
                                            <span className="font-semibold text-fg">{formatPrice(shippingFee)}</span>
                                        ) : (
                                            <span className="text-emerald-500 font-semibold uppercase text-[11px]">
                                                Free Islandwide
                                            </span>
                                        )}
                                    </div>
                                    {codFee > 0 && (
                                        <div className="flex justify-between text-muted">
                                            <span>COD Handling Fee</span>
                                            <span className="font-semibold text-fg">{formatPrice(codFee)}</span>
                                        </div>
                                    )}
                                    <div className="pt-3 border-t border-border/60 flex items-baseline justify-between">
                                        <div>
                                            <span className="font-display font-extrabold text-sm uppercase tracking-wide text-fg">
                                                Grand Total
                                            </span>
                                            <p className="text-[10px] text-muted">Includes taxes & official warranty</p>
                                        </div>
                                        <span className="text-2xl font-black font-display text-accent">
                                            {formatPrice(finalTotal)}
                                        </span>
                                    </div>
                                </div>

                                {/* Pay Now Button */}
                                <button
                                    type="submit"
                                    disabled={isProcessing}
                                    className="w-full mt-6 py-4 px-6 rounded-xl bg-accent text-accent-fg font-black uppercase tracking-wider text-sm flex items-center justify-center gap-2 hover:opacity-95 active:scale-[0.99] transition-all shadow-lg hover:shadow-cyan-500/25 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                >
                                    {isProcessing ? (
                                        <>
                                            <Loader2 className="w-5 h-5 animate-spin" />
                                            <span>{paymentMethodType === "cod" ? "Placing Order..." : "Processing Payment..."}</span>
                                        </>
                                    ) : (
                                        <>
                                            {paymentMethodType === "cod" ? <Banknote className="w-4 h-4" /> : <Lock className="w-4 h-4" />}
                                            <span>
                                                {paymentMethodType === "cod"
                                                    ? `Place COD Order (${formatPrice(finalTotal)})`
                                                    : `Pay Now (${formatPrice(finalTotal)})`}
                                            </span>
                                        </>
                                    )}
                                </button>

                                {/* Guarantees */}
                                <div className="mt-5 pt-4 border-t border-border/50 space-y-2 text-[11px] text-muted">
                                    <div className="flex items-center gap-2">
                                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                                        <span>Official ComLink hardware warranty active on dispatch</span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Truck className="w-3.5 h-3.5 text-cyan-500 shrink-0" />
                                        <span>Track real-time status in Processing under My Orders</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </>
    );
}
