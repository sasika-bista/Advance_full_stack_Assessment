
import axios from 'axios';
import api from './api';

export async function initializeCsrf(): Promise<void> {
    await axios.get('/sanctum/csrf-cookie');
}

export async function getCurrentUser() {
    const response = await api.get('/user');

    return response.data;
}