const mqtt = require('mqtt');
const axios = require('axios');

const MQTT_BROKER_URL = 'mqtt://127.0.0.1:1883'; // Use the reliable IP for localhost
const MQTT_TOPIC = 'enrollments/success';
const NOTIFICATION_API_URL = 'YOUR_NETLIFY_FUNCTION_URL_GOES_HERE';

if (NOTIFICATION_API_URL.includes('YOUR_NETLIFY')) {
    console.error("CRITICAL: Update the Netlify Function URL before running!");
    process.exit(1);
}

const client = mqtt.connect(MQTT_BROKER_URL);

client.on('connect', () => {
    console.log('✅ Subscriber connected to MQTT Broker.');
    client.subscribe(MQTT_TOPIC, () => {
        console.log(`✅ Subscribed to topic: '${MQTT_TOPIC}'.`);
    });
});

client.on('message', async (topic, message) => {
    console.log(`\n📬 Received enrollment event: ${message.toString()}`);
    try {
        const payload = JSON.parse(message.toString());
        console.log('🚀 Forwarding to cloud confirmation API...');
        const response = await axios.post(NOTIFICATION_API_URL, payload);
        console.log(`✅ Cloud function responded with Status: ${response.status}.`);
    } catch (error) {
        console.error('❌ Error calling confirmation API:', error.message);
    }
});