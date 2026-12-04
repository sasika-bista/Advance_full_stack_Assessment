import axios from "axios";

const api = axios.create({
    baseURL: process.env.NEXT_PUBLLIC_API_URL,
    headers: {
        "content-Type": "application/json",
        Accept: "application/json",
    },
    withCredentials: true,
    withXSRFToken: true,
});

export default api;

