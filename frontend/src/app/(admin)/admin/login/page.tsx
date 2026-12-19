import { Suspense } from "react";
import { LoginForm } from "@/components/admin/LoginForm";

export default function AdminLoginPage() {
  return (
    <div className="admin-center">
      <Suspense>
        <LoginForm />
      </Suspense>
    </div>
  );
}
