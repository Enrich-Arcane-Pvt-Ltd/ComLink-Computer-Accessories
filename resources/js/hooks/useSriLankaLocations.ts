import { useEffect, useMemo, useState } from "react";
import axios from "axios";

let cachedProvinces: Record<string, string[]> | null = null;
let pendingRequest: Promise<Record<string, string[]>> | null = null;

async function fetchSriLankaLocations(): Promise<Record<string, string[]>> {
    if (cachedProvinces) {
        return cachedProvinces;
    }
    if (!pendingRequest) {
        pendingRequest = axios
            .get<{ provinces: Record<string, string[]> }>("/api/locations/sri-lanka")
            .then((res) => {
                cachedProvinces = res.data?.provinces ?? {};
                return cachedProvinces;
            })
            .catch(() => ({}))
            .finally(() => {
                pendingRequest = null;
            });
    }
    return pendingRequest;
}

export function useSriLankaLocations() {
    const [provincesMap, setProvincesMap] = useState<Record<string, string[]>>(
        () => cachedProvinces ?? {}
    );

    useEffect(() => {
        if (cachedProvinces) {
            setProvincesMap(cachedProvinces);
            return;
        }
        let active = true;
        fetchSriLankaLocations().then((data) => {
            if (active) {
                setProvincesMap(data);
            }
        });
        return () => {
            active = false;
        };
    }, []);

    const provinceList = useMemo(() => Object.keys(provincesMap), [provincesMap]);

    const allCities = useMemo(
        () =>
            Array.from(new Set(Object.values(provincesMap).flat())).sort((a, b) =>
                a.localeCompare(b)
            ),
        [provincesMap]
    );

    const getCitiesForProvince = (province: string): string[] => {
        if (province && provincesMap[province]) {
            return provincesMap[province];
        }
        return allCities;
    };

    return { provincesMap, provinceList, allCities, getCitiesForProvince };
}
