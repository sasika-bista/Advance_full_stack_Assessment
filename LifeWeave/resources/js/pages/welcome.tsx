
import { useState } from 'react';
import api from '@/lib/api';
import { initializeCsrf } from '@/lib/auth';

export default function Welcome() {
    const [message, setMessage] = useState('');

    async function testLogin() {
        try {
            await initializeCsrf();

            const response = await api.post('/login', {
                email: 'testuser1@example.com',
                password: 'Password123',
            });

            setMessage(JSON.stringify(response.data, null, 2));
        } catch (error: any) {
            setMessage(
                JSON.stringify(
                    error.response?.data ?? error.message,
                    null,
                    2
                )
            );
        }
    }

    return (
        <div>
            <h1>LifeWeave - Login Test</h1>

            <button onClick={testLogin}>
                Test Login
            </button>

            <pre>{message}</pre>
        </div>
    );
}
