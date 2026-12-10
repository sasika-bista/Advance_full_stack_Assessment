
import { useState } from 'react';
import api from '@/lib/api';
import { initializeCsrf, getCurrentUser } from '@/lib/auth';

export default function Welcome() {
    const [message, setMessage] = useState('');
    const [loading, setLoading] = useState(false);

    async function testRegistration() {
        setLoading(true);
        setMessage('');

        try {
            await initializeCsrf();

            // Register a new user
            const response = await api.post('/register', {
                name: 'LifeWeave Test User',
                email: `test${Date.now()}@example.com`,
                password: 'Password123!',
                password_confirmation: 'Password123!',
            });

            console.log('Registration response:', response.data);

            // Check authenticated user
            const user = await getCurrentUser();

            console.log('Authenticated user:', user);

            // Retrieve default categories and tags
            const [categoriesResponse, tagsResponse] = await Promise.all([
                api.get('/categories'),
                api.get('/tags'),
            ]);

            const result = {
                registration: response.data.message,
                authenticatedUser: user,
                categories: categoriesResponse.data,
                tags: tagsResponse.data,
            };

            setMessage(JSON.stringify(result, null, 2));

        } catch (error: any) {
            console.error(error);

            setMessage(
                JSON.stringify(
                    error.response?.data ?? error.message,
                    null,
                    2
                )
            );
        } finally {
            setLoading(false);
        }
    }

    return (
        <div style={{ padding: '30px' }}>
            <h1>LifeWeave - Registration Test</h1>

            <button onClick={testRegistration} disabled={loading}>
                {loading ? 'Testing...' : 'Test Registration'}
            </button>

            <pre style={{ marginTop: '20px', whiteSpace: 'pre-wrap' }}>
                {message}
            </pre>
        </div>
    );
}
