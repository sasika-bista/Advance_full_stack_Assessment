import axios from 'axios';

export async function initializerCsrf() {
    await axios.get('/sanctum/csrf-cookie');
}