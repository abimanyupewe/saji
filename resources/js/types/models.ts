export type Role = {
    id: number;
    name: string;
};

export type BranchSummary = {
    id: number;
    name: string;
};

export type Branch = BranchSummary & {
    address: string | null;
    phone: string | null;
    is_active: boolean;
    users_count?: number;
    categories_count?: number;
    products_count?: number;
    dining_tables_count?: number;
    created_at: string;
    updated_at: string;
};

export type Category = {
    id: number;
    branch_id: number;
    name: string;
    products_count?: number;
    created_at: string;
    updated_at: string;
};

export type Product = {
    id: number;
    branch_id: number;
    category_id: number;
    name: string;
    description: string | null;
    price: string;
    image: string | null;
    is_active: boolean;
    category?: BranchSummary;
    created_at: string;
    updated_at: string;
};

export type DiningTable = {
    id: number;
    branch_id: number;
    name: string;
    status: 'available' | 'occupied';
    transactions_count?: number;
    created_at: string;
    updated_at: string;
};

export type Payment = {
    id: number;
    transaction_id: number;
    payment_method: string;
    amount_received: string;
    change_amount: string;
    paid_at: string;
};

export type TransactionItem = {
    id: number;
    transaction_id: number;
    product_id: number;
    product_name: string;
    price: string;
    quantity: number;
    subtotal: string;
    product?: BranchSummary;
};

export type Transaction = {
    id: number;
    branch_id: number;
    user_id: number;
    table_id: number | null;
    invoice_number: string;
    order_type: 'dine_in' | 'takeaway';
    subtotal: string;
    total: string;
    status: string;
    created_at: string;
    updated_at: string;
    branch?: Branch;
    cashier?: { id: number; name: string };
    dining_table?: BranchSummary | null;
    items?: TransactionItem[];
    payment?: Payment | null;
};

export type ReportSummary = {
    transaction_count: number;
    total_sales: string;
};

export type DailySale = ReportSummary & {
    date: string;
};

export type UserRow = {
    id: number;
    name: string;
    email: string;
    role_id: number;
    is_active: boolean;
    email_verified_at: string | null;
    role?: Role;
    branches?: BranchSummary[];
    created_at: string;
    updated_at: string;
};

export type PaginatorLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginator<T> = {
    data: T[];
    current_page: number;
    first_page_url: string;
    from: number | null;
    last_page: number;
    last_page_url: string;
    links: PaginatorLink[];
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
};
