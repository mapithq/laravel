import { Form } from '@inertiajs/react'

export default function Billing() {
    return (
        <Form action="/orders" method="post">
            <button type="submit">Pay</button>
        </Form>
    )
}
