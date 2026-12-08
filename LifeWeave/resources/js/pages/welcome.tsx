
import { useState } from 'react';
import api from '@/lib/api';
import { initializeCsrf } from '@/lib/auth';

export default function Welcome() {
    const [message, setMessage] = useState('');

    async function testRegistration() {
        try {
            await initializeCsrf();

            const response = await api.post('/register', {
                name: 'Test User',
                email: `test${Date.now()}@example.com`,
                password: 'Password123',
                password_confirmation: 'Password123',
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
            <h1>LifeWeave Registration Test</h1>

            <button onClick={testRegistration}>
                Test Registration
            </button>

            <pre>{message}</pre>
        </div>
    );
}
