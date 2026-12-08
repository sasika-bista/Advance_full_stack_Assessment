
import axios from 'axios';

export async function initializeCsrf(): Promise<void> {
    await axios.get('/sanctum/csrf-cookie');
}
