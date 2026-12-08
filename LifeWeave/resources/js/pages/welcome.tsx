
import { useState } from 'react';
import api from '@/lib/api';
import { initializeCsrf, getCurrentUser } from '@/lib/auth';

export default function Welcome() {
    const [message, setMessage] = useState('');

    async function testLogout() {
        try {
            await initializeCsrf();

            // First, check the authenticated user
            const user = await getCurrentUser();

            console.log('Currently authenticated:', user);

            // Log out the user
            const response = await api.post('/logout');

            setMessage(JSON.stringify(response.data, null, 2));

            // Verify that the session is no longer authenticated
            try {
                await getCurrentUser();
                setMessage('Logout verification failed: User is still authenticated.');
            } catch {
                setMessage('Logout successful! User is no longer authenticated.');
            }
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
            <h1>LifeWeave - Logout Test</h1>

            <button onClick={testLogout}>
                Test Logout
            </button>

            <pre>{message}</pre>
        </div>
    );
}
