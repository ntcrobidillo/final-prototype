exports.handler = async (event) => {
  if (event.httpMethod !== 'POST') {
    return { statusCode: 405, body: 'Method Not Allowed' };
  }
  try {
    const { user_email, user_name, courseId } = JSON.parse(event.body);

    // Simulate sending a confirmation email
    console.log(`SIMULATING EMAIL to ${user_email}: Hello ${user_name}, you have successfully enrolled in ${courseId}.`);

    return {
      statusCode: 200,
      body: JSON.stringify({ message: 'Confirmation processed.' }),
    };
  } catch (error) {
    console.error('Function Error:', error);
    return {
      statusCode: 500,
      body: JSON.stringify({ error: 'Internal Server Error.' }),
    };
  }
};