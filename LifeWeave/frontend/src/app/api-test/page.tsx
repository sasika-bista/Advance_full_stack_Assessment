"use client";

import { useEffect, useState } from "react";
import api from "@/lib/api";

type HealthResponse = {
    success: boolean;
    message: string;
}

export default function APiTestPage() {
    const [message, setMessage] = useState("Connecting..");
    const [error, setError] = useState("");

    useEffect(() => {
        api.get<HealthResponse>("/health")
            .then((response) => {
                setMessage(response.data.message);
            })
            .catch((error) => {
                console.log(error);
                setError("Could not connect to Laravel API.");
            })
    }, []);

    return (
        <main>
            <h1>LifeWeave API Test</h1>

            <p>{message}</p>

            {error && <p>{error}</p>}
        </main>
    )
}