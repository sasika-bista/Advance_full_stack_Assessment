import api from "./api";

export async function testApi() {
    try {
        const response = await api.get('/health');

        console.log(response.data);
    }catch(error){
        console.log('APi request failed: ' , error);
    }
}